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
    public function validate(
        RobotsTxtValidationInputDTO $input,
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $diagnostics = [];
        $groups = [];
        $allowed = [];
        $blocked = [];
        $agents = [];
        $agentsAreOpen = false;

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
                // Lines of User-agent that follow each other share one group.
                $agents = $agentsAreOpen ? $agents : [];
                $agentsAreOpen = true;
                $agent = strtolower($record['value']);
                $agents[] = $agent;
                $groups[$agent] ??= ['name' => $record['value'], 'line' => $record['line']];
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

            $agentsAreOpen = false;
            foreach ($record['value'] === '' ? [] : $agents as $agent) {
                if ($record['name'] === 'allow') {
                    $allowed[$agent][$record['value']] = true;
                } else {
                    $blocked[$agent][$record['value']] = true;
                }
            }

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

        array_push($diagnostics, ...self::groupsWithoutWildcardRules($groups, $allowed, $blocked));

        return new SeoCompanionValidationResultDTO(diagnostics: $diagnostics);
    }

    /**
     * A crawler with its own group ignores the group of `*`, so a path that only `*` blocks stays open for it.
     *
     * @param array<array-key, array{name: string, line: int}> $groups the first line of each crawler, by its name in lower case
     * @param array<array-key, array<array-key, true>> $allowed the paths of each crawler
     * @param array<array-key, array<array-key, true>> $blocked
     * @return list<SeoCompanionDiagnosticDTO>
     */
    private static function groupsWithoutWildcardRules(array $groups, array $allowed, array $blocked): array
    {
        // Closing the whole site and opening it for some crawlers is a choice, not a forgotten rule.
        $wildcardPaths = array_filter(
            array_map(strval(...), array_keys(array_diff_key($blocked['*'] ?? [], $allowed['*'] ?? []))),
            static fn(string $path): bool => !in_array(rtrim($path, '*'), ['', '/'], true),
        );
        $diagnostics = [];
        foreach ($wildcardPaths === [] ? [] : $groups as $agent => $group) {
            if ($group['name'] === '*' || !self::isProductToken($group['name'])) {
                continue;
            }

            $covering = [];
            foreach (array_keys($blocked[$agent] ?? []) as $path) {
                $covering[rtrim((string) $path, '*')] = true;
            }
            if (isset($covering['']) || isset($covering['/'])) {
                continue;
            }

            $open = array_values(array_filter(
                $wildcardPaths,
                static fn(string $path): bool => !isset($allowed[$agent][$path]) && !self::startsWithOneOf($path, $covering),
            ));
            if ($open === []) {
                continue;
            }

            if (count($diagnostics) >= RobotsTxtParser::MAX_LINE_DIAGNOSTICS) {
                $diagnostics[] = new SeoCompanionDiagnosticDTO(
                    code: 'robots_rfc9309_diagnostics_limit_reached',
                    severity: 'info',
                    message: "Too many groups leave out rules of the * group to list all of them. The group on line {$group['line']} and the groups after it were not compared.",
                    field: 'document',
                    origin: 'protocol',
                    profile: 'rfc9309',
                    target: new SeoDiagnosticTargetDTO('robots_document'),
                );
                break;
            }

            $more = count($open) - 3;
            $diagnostics[] = self::diagnostic(
                'robots_rfc9309_group_without_wildcard_rules',
                'user_agent',
                $group['line'],
                "{$group['name']} follows only its own group, so it can open paths that the * group blocks: "
                    . implode(', ', array_map(self::readablePath(...), array_slice($open, 0, 3))) . ($more > 0 ? ", and {$more} more" : '')
                    . '. Repeat them in its group if it must not open them.',
            );
        }

        return $diagnostics;
    }

    /** Keeps the message valid UTF-8, so that a report with it can be written as JSON. */
    private static function readablePath(string $path): string
    {
        return preg_match('//u', $path) === 1
            ? $path
            : (string) preg_replace_callback('/[^\x20-\x7E]/', static fn(array $match): string => rawurlencode($match[0]), $path);
    }

    /** @param array<array-key, true> $prefixes */
    private static function startsWithOneOf(string $path, array $prefixes): bool
    {
        for ($length = strlen($path); $length >= 0; $length--) {
            if (isset($prefixes[substr($path, 0, $length)])) {
                return true;
            }
        }

        return false;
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
            severity: match ($code) {
                'robots_rfc9309_group_without_wildcard_rules' => 'info',
                'robots_rfc9309_leading_wildcard_compatibility' => 'warning',
                default => 'error',
            },
            message: $message,
            field: $field,
            origin: 'protocol',
            profile: 'rfc9309',
            target: new SeoDiagnosticTargetDTO('robots_rule', line: $line),
        );
    }
}
