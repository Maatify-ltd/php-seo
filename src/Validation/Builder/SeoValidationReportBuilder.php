<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Builder;

use Maatify\Seo\Validation\DTO\SeoValidationIssueDTO;
use Maatify\Seo\Validation\DTO\SeoValidationReportDTO;
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Service\SeoValidationScoreCalculator;

/** Validates and scores the metadata of one page, and returns a report. */
final class SeoValidationReportBuilder
{
    /**
     * Checks the values of one page, scores them, and returns both as one report.
     *
     * @param array<string, mixed>|object $meta
     * @param array<string, mixed> $validationOptions the options of SeoMetaValidator::validate()
     * @param array<string, mixed> $scoreOptions the options of SeoValidationScoreCalculator::score()
     * @param array<string, mixed> $context your own data, such as the URL of the page. The report returns it unchanged.
     * @throws \Maatify\Seo\Exception\SeoInvalidArgumentException In the same cases as SeoMetaValidator::validate() and SeoValidationScoreCalculator::score().
     */
    public static function build(
        array|object $meta,
        array $validationOptions = [],
        array $scoreOptions = [],
        array $context = [],
    ): SeoValidationReportDTO {
        $validationResult = SeoMetaValidator::validate($meta, $validationOptions);
        $score = SeoValidationScoreCalculator::score($validationResult, $scoreOptions);

        return new SeoValidationReportDTO(
            isValid: $validationResult->isValid,
            isHealthy: $score->isHealthy,
            score: $score->score,
            grade: $score->grade,
            errorCount: $score->errorCount,
            warningCount: $score->warningCount,
            infoCount: $score->infoCount,
            issues: self::issuesToArray($validationResult->issues),
            errors: self::issuesToArray($validationResult->errors),
            warnings: self::issuesToArray($validationResult->warnings),
            info: self::issuesToArray($validationResult->info),
            deductions: $score->deductions,
            context: $context,
            summary: self::summary($validationResult->isValid, $score->isHealthy, $score->warningCount),
        );
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @return list<array{code: string, severity: string, message: string, field: string|null}>
     */
    private static function issuesToArray(array $issues): array
    {
        return array_map(static fn(SeoValidationIssueDTO $issue): array => $issue->toArray(), $issues);
    }

    /** @return array{status: string, message: string} */
    private static function summary(bool $isValid, bool $isHealthy, int $warningCount): array
    {
        if (!$isValid) {
            return ['status' => 'fail', 'message' => 'SEO validation failed.'];
        }

        if ($warningCount > 0 || !$isHealthy) {
            return ['status' => 'warning', 'message' => 'SEO validation completed with warnings.'];
        }

        return ['status' => 'pass', 'message' => 'SEO validation passed.'];
    }
}
