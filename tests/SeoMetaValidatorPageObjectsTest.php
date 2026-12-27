<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Validation\Builder\SeoValidationBatchReportBuilder;
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoValidationIssueDTO;
use Maatify\Seo\Validation\DTO\SeoValidationResultDTO;
use Maatify\Seo\Validation\Service\OpenGraphProtocolValidator;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

/*
 * The page objects of the package get the same checks as their metadata and schemas.
 */

function pageObjectsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

/** @return list<string> */
function pageObjectsIssues(SeoValidationResultDTO $result): array
{
    return array_map(static fn(SeoValidationIssueDTO $issue): string => $issue->code . ' ' . $issue->field, $result->issues);
}

/** @return list<string> */
function pageObjectsDiagnostics(SeoCompanionValidationResultDTO $result): array
{
    return array_map(static fn(SeoCompanionDiagnosticDTO $diagnostic): string => $diagnostic->code, $result->diagnostics);
}

$title = 'A page title of a good length';
$description = str_repeat('A clear description. ', 4);
$options = ['canonicalUrl' => 'https://example.com/a', 'imageUrl' => 'https://example.com/a.jpg'];
$badProduct = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => 'Mug', 'offers' => 5];

$builder = (new FluentSeoBuilder())->title($title)->description($description)->canonical('https://example.com/a')->openGraphImage('https://example.com/a.jpg');
$preset = SeoPagePresetFactory::generic($title, $description, $options);
pageObjectsAssertSame('a good builder', [], pageObjectsIssues(SeoMetaValidator::validate($builder)));
pageObjectsAssertSame('a good payload', [], pageObjectsIssues(SeoMetaValidator::validate($builder->buildPayload())));
pageObjectsAssertSame('a good preset', [], pageObjectsIssues(SeoMetaValidator::validate($preset)));

$expected = ['title_too_short title', 'missing_og_image og:image', 'json_ld_invalid_property jsonLd.0.offers'];
$badBuilder = (new FluentSeoBuilder())->title('Short')->description($description)->schema($badProduct);
pageObjectsAssertSame('a bad builder', $expected, pageObjectsIssues(SeoMetaValidator::validate($badBuilder)));
pageObjectsAssertSame('a bad payload', $expected, pageObjectsIssues(SeoMetaValidator::validate($badBuilder->buildPayload())));
pageObjectsAssertSame(
    'a bad preset',
    ['title_too_short title', 'missing_og_image og:image', 'json_ld_invalid_property jsonLd.1.offers'],
    pageObjectsIssues(SeoMetaValidator::validate(SeoPagePresetFactory::generic('Short', $description, ['extraSchemas' => [$badProduct]]))),
);

// A builder without a title is a page with an issue, not an error, also in a batch.
$untitled = (new FluentSeoBuilder())->description($description)->schema($badProduct);
$untitledIssues = pageObjectsIssues(SeoMetaValidator::validate($untitled));
pageObjectsAssertSame('a builder without a title', [true, true], [in_array('missing_title title', $untitledIssues, true), in_array('json_ld_invalid_property jsonLd.0.offers', $untitledIssues, true)]);
pageObjectsAssertSame('a batch with an untitled page', 2, count(SeoValidationBatchReportBuilder::build([['meta' => $untitled], ['meta' => $builder]])->reports));

// The other entry points read the same objects.
pageObjectsAssertSame('report of a builder', 100, SeoValidationReportBuilder::build($builder)->score);
foreach (['builder' => $builder, 'preset' => $preset] as $label => $page) {
    $metaTags = $page instanceof FluentSeoBuilder ? $page->buildMetaTags() : $page->metaTags;
    pageObjectsAssertSame("companion of a {$label}", pageObjectsDiagnostics(SeoMetaValidator::validateWithCompanion($metaTags)), pageObjectsDiagnostics(SeoMetaValidator::validateWithCompanion($page)));
    pageObjectsAssertSame("Open Graph of a {$label}", ['missing_og_image_alt'], pageObjectsDiagnostics((new OpenGraphProtocolValidator())->validate($page)));
}

// Rendered HTML cannot be checked, so it must not be reported as a page without a title.
$message = null;
try {
    SeoMetaValidator::validate($builder->renderDto());
} catch (SeoInvalidArgumentException $exception) {
    $message = $exception->getMessage();
}
pageObjectsAssertSame('rendered HTML', true, str_contains((string) $message, 'Pass the FluentSeoBuilder'));

echo "SEO meta validator page object tests passed\n";
