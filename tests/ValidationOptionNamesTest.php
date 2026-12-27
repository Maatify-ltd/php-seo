<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Validation\Builder\SeoValidationBatchReportBuilder;
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;
use Maatify\Seo\Validation\Config\SeoValidationPreset;
use Maatify\Seo\Validation\DTO\SeoValidationResultDTO;
use Maatify\Seo\Validation\Service\OpenGraphProtocolValidator;
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Service\SeoValidationScoreCalculator;

/*
 * A misspelled validation or score option throws, because the check would run with other limits than the caller asked for.
 */

/** @param callable(): mixed $call */
function validationOptionNamesMessage(callable $call): ?string
{
    try {
        $call();
    } catch (SeoInvalidArgumentException $exception) {
        return $exception->getMessage();
    }

    return null;
}

function validationOptionNamesAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$meta = ['title' => 'A page title'];
$checkMessage = static fn(string $name): string => "Field [{$name}] is invalid: There is no such option. The options are titleMinLength, titleMaxLength, descriptionMinLength, descriptionMaxLength, requireCanonical.";
$scoreMessage = 'Field [penalty] is invalid: There is no such option. The options are errorPenalty, warningPenalty, infoPenalty, healthyMinimumScore.';

validationOptionNamesAssertSame('validate', $checkMessage('titelMinLength'), validationOptionNamesMessage(static fn() => SeoMetaValidator::validate($meta, ['titelMinLength' => 5])));
validationOptionNamesAssertSame('companion', $checkMessage('canonical'), validationOptionNamesMessage(static fn() => SeoMetaValidator::validateWithCompanion($meta, ['canonical' => true])));
validationOptionNamesAssertSame('Open Graph', $checkMessage('canonical'), validationOptionNamesMessage(static fn() => (new OpenGraphProtocolValidator())->validate($meta, ['canonical' => true])));
validationOptionNamesAssertSame('score', $scoreMessage, validationOptionNamesMessage(static fn() => SeoValidationScoreCalculator::score(new SeoValidationResultDTO([]), ['penalty' => 5])));
validationOptionNamesAssertSame('report', $scoreMessage, validationOptionNamesMessage(static fn() => SeoValidationReportBuilder::build($meta, [], ['penalty' => 5])));
validationOptionNamesAssertSame('batch report', $checkMessage('canonical'), validationOptionNamesMessage(static fn() => SeoValidationBatchReportBuilder::build([['meta' => $meta]], ['canonical' => true])));

foreach ([SeoValidationPreset::minimal(), SeoValidationPreset::standard(), SeoValidationPreset::strict()] as $preset) {
    validationOptionNamesAssertSame('a preset', null, validationOptionNamesMessage(static fn() => SeoValidationReportBuilder::build($meta, $preset['validationOptions'], $preset['scoreOptions'])));
}

echo "Validation option name tests passed\n";
