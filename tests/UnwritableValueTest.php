<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

/*
 * JSON cannot hold INF, NAN, or text that is not UTF-8. The package names the field, and no PHP warning appears.
 */

function unwritableValueAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

set_error_handler(static function (int $level, string $message): bool {
    fwrite(STDERR, "PHP reported: {$message}\n");
    exit(1);
});

/** @param callable(): mixed $call */
function unwritableValueAssertThrows(string $label, string $message, callable $call): void
{
    try {
        $call();
        $actual = [null, null];
    } catch (SeoInvalidArgumentException $exception) {
        $actual = [$exception->getMessage(), $exception->getCode()];
    }
    unwritableValueAssertSame($label, [$message, SeoErrorCode::INVALID_VALUE], $actual);
}

$offer = static fn(float $price): array => ['title' => 'A valid page title', 'schemas' => [['@context' => 'https://schema.org', '@type' => 'Product', 'name' => 'Mug', 'offers' => ['@type' => 'Offer', 'price' => $price, 'priceCurrency' => 'USD'], 'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => $price, 'reviewCount' => 2]]]];
foreach ([NAN, INF, -INF] as $value) {
    $price = 'Field [product.price] is invalid: Expected a price such as 19.99, but the value is INF or NAN.';
    unwritableValueAssertThrows('product preset', $price, static fn() => SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'price' => $value]));
    unwritableValueAssertThrows('offer preset', str_replace('product.', 'offer.', $price), static fn() => EcommerceSeoPresetFactory::offerLanding('Mug', null, ['price' => $value]));

    $fields = [];
    foreach (SeoMetaValidator::validate($offer($value))->issues as $issue) {
        if ($issue->code === 'json_ld_invalid_property') {
            $fields[$issue->field] = $issue->message;
        }
    }
    unwritableValueAssertSame('the validator names both fields', array_fill_keys(['jsonLd.0.offers.price', 'jsonLd.0.aggregateRating.ratingValue'], 'The value is INF or NAN, which JSON cannot hold.'), array_intersect_key($fields, ['jsonLd.0.offers.price' => 1, 'jsonLd.0.aggregateRating.ratingValue' => 1]));
}

$exporter = new SeoMetadataExporter();
$redirect = static fn(string $slug): RedirectDTO => new RedirectDTO(1, 'product', 1, $slug, 'product', '2', 301, '2026-01-01 00:00:00', null);
$broken = [$redirect('/a'), $redirect(substr('/صورة', 0, 4))];
unwritableValueAssertThrows('refused row', 'Field [export] is invalid: The import would refuse it: redirects[1]: Field [requestedSlug] is invalid: Expected valid UTF-8 text. (id 1)', static fn() => $exporter->export([], $broken));
$export = ['data' => ['redirects' => array_map(static fn(RedirectDTO $row): array => $row->jsonSerialize(), $broken)]];
unwritableValueAssertThrows('export', 'Field [export.data.redirects.1.requested_slug] is invalid: JSON cannot hold the value: Malformed UTF-8 characters, possibly incorrectly encoded.', static fn() => $exporter->toJson($export));
unwritableValueAssertThrows('export of an array', 'Field [export.data] is invalid: JSON cannot hold the value: Inf and NaN cannot be JSON encoded.', static fn() => $exporter->toJson(['data' => NAN]));

$loop = ['data' => []];
$loop['data']['self'] = &$loop;
unwritableValueAssertThrows('an array that contains itself', 'Field [export] is invalid: JSON cannot hold the value: Recursion detected.', static fn() => $exporter->toJson($loop));

echo "Unwritable value tests passed\n";
