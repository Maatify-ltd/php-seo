<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoDiagnosticTargetDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;

/** Checks a robots.txt file against RFC 9309, the robots.txt standard. */
final class Rfc9309RobotsValidator
{
    /**
     * Returns the problems of the file, and a note for each crawler whose own group opens paths that the `*` group blocks. It
     * stops after 1,000 of them, or when the comparison of the groups takes too long, and says so in one more diagnostic.
     * $context is not used.
     */
    public function validate(
        RobotsTxtValidationInputDTO $input,
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $diagnostics = [];
        $groups = new RobotsGroupComparison();

        foreach (RobotsTxtParser::parse($input->content) as $record) {
            if (count($diagnostics) >= RobotsTxtParser::MAX_LINE_DIAGNOSTICS) {
                $diagnostics[] = new SeoCompanionDiagnosticDTO(
                    code: 'robots_rfc9309_diagnostics_limit_reached',
                    severity: 'info',
                    message: "The document has too many problems to list all of them. Line {$record['line']} and the lines after it were not checked.",
                    field: 'document',
                    origin: 'protocol',
                    profile: 'rfc9309',
                    target: new SeoDiagnosticTargetDTO('robots_document'),
                );

                return new SeoCompanionValidationResultDTO(diagnostics: $diagnostics);
            }

            if ($record['name'] === 'user-agent') {
                $groups->addCrawler($record['value'], $record['line']);
                if (self::hasForbiddenControl($record['value'])) {
                    $diagnostics[] = self::diagnostic(
                        'robots_rfc9309_control_character_invalid',
                        'user_agent',
                        $record['line'],
                        'A parsed User-agent product-token contains a forbidden control character.',
                    );
                } elseif (!self::isProductToken($record['value'])) {
                    $diagnostics[] = self::diagnostic(
                        'robots_rfc9309_product_token_invalid',
                        'user_agent',
                        $record['line'],
                        'The User-agent product-token must be an RFC identifier or *.',
                    );
                }

                continue;
            }

            if ($record['name'] !== 'allow' && $record['name'] !== 'disallow') {
                continue;
            }

            $groups->addRule($record['name'] === 'allow', $record['value']);

            if (self::hasForbiddenControl($record['value'])) {
                $diagnostics[] = self::diagnostic(
                    'robots_rfc9309_control_character_invalid',
                    'path',
                    $record['line'],
                    'A parsed rule path contains a forbidden control character.',
                );
                continue;
            }

            if ($record['value'] === '') {
                continue;
            }

            if (str_contains($record['value'], ' ')) {
                $diagnostics[] = self::diagnostic(
                    'robots_rfc9309_path_space_unencoded',
                    'path',
                    $record['line'],
                    'A rule path has a raw space, so it does not match the encoded URL. Write %20 instead.',
                );
            }

            if (str_starts_with($record['value'], '*')) {
                $diagnostics[] = self::diagnostic(
                    'robots_rfc9309_leading_wildcard_compatibility',
                    'path',
                    $record['line'],
                    'A leading wildcard path is preserved as a compatibility case.',
                );
                continue;
            }

            if (!str_starts_with($record['value'], '/')) {
                $diagnostics[] = self::diagnostic(
                    'robots_rfc9309_path_pattern_invalid',
                    'path',
                    $record['line'],
                    'A non-empty RFC path-pattern must begin with / or use the fixed leading-wildcard compatibility form.',
                );
            }
        }

        array_push($diagnostics, ...$groups->diagnostics(RobotsTxtParser::MAX_LINE_DIAGNOSTICS - count($diagnostics)));

        return new SeoCompanionValidationResultDTO(diagnostics: $diagnostics);
    }

    private static function isProductToken(string $value): bool
    {
        return $value === '*' || preg_match('/\A[-A-Za-z_]+\z/', $value) === 1;
    }

    private static function hasForbiddenControl(string $value): bool
    {
        return preg_match('/[\x00-\x09\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1;
    }

    private static function diagnostic(
        string $code,
        string $field,
        int $line,
        string $message,
    ): SeoCompanionDiagnosticDTO {
        return new SeoCompanionDiagnosticDTO(
            code: $code,
            severity: $code === 'robots_rfc9309_leading_wildcard_compatibility' ? 'warning' : 'error',
            message: $message,
            field: $field,
            origin: 'protocol',
            profile: 'rfc9309',
            target: new SeoDiagnosticTargetDTO('robots_rule', line: $line),
        );
    }
}
