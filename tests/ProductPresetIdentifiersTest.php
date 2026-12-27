<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Validation\DTO\SeoValidationIssueDTO;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

/*
 * The product preset writes the global identifiers and the average rating.
 */

function productPresetIdentifiersAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$schema = EcommerceSeoPresetFactory::productDetail('Mug', null, [
    'name' => 'Mug',
    'gtin' => '06223000000000',
    'mpn' => 'MUG-1',
    'aggregateRating' => ['ratingValue' => 4.5, 'reviewCount' => 12],
])->schemas[0]->jsonSerialize();
productPresetIdentifiersAssertSame('gtin', '06223000000000', $schema['gtin'] ?? null);
productPresetIdentifiersAssertSame('mpn', 'MUG-1', $schema['mpn'] ?? null);
productPresetIdentifiersAssertSame('rating', ['@type' => 'AggregateRating', 'ratingValue' => 4.5, 'reviewCount' => 12], $schema['aggregateRating'] ?? null);

// A record of the application may hold these columns without a value.
$empty = EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', 'gtin' => null, 'mpn' => null, 'aggregateRating' => null])->schemas[0]->jsonSerialize();
productPresetIdentifiersAssertSame('null values', [], array_intersect_key($empty, ['gtin' => 1, 'mpn' => 1, 'aggregateRating' => 1]));

// AVG() and COUNT() of a product without ratings.
foreach ([['ratingValue' => null, 'reviewCount' => 0], ['ratingValue' => 0, 'reviewCount' => '0'], ['ratingValue' => 0, 'reviewCount' => 0, 'ratingCount' => 0]] as $rating) {
    $none = EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', 'aggregateRating' => $rating])->schemas[0]->jsonSerialize();
    productPresetIdentifiersAssertSame('no ratings ' . json_encode($rating), false, array_key_exists('aggregateRating', $none));
}

$numeric = EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', 'aggregateRating' => ['ratingValue' => '4.5000', 'bestRating' => 10, 'reviewCount' => 0, 'ratingCount' => '12']])->schemas[0]->jsonSerialize();
productPresetIdentifiersAssertSame('numeric strings, and a count of zero', ['@type' => 'AggregateRating', 'ratingValue' => '4.5000', 'bestRating' => 10, 'ratingCount' => '12'], $numeric['aggregateRating'] ?? null);

// Every rating that the preset accepts also passes the validator of the package.
foreach ([['ratingValue' => 1], ['ratingValue' => 5.0], ['ratingValue' => 87, 'bestRating' => 100], ['ratingValue' => '87', 'bestRating' => '100'], ['ratingValue' => 0, 'worstRating' => 0]] as $rating) {
    $page = EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', 'aggregateRating' => $rating + ['reviewCount' => 3]]);
    $codes = array_map(static fn(SeoValidationIssueDTO $issue): string => $issue->code, SeoMetaValidator::validate($page)->issues);
    productPresetIdentifiersAssertSame('a rating in its scale ' . json_encode($rating), false, in_array('json_ld_invalid_property', $codes, true));
}

$scaleMessage = static fn(string $value): string => "Field [product.aggregateRating.ratingValue] is invalid: [{$value}] is outside the rating scale. Without bestRating and worstRating, the scale is 1 to 5. Pass the scale of your rating, such as bestRating 100 and worstRating 0.";
$valueMessage = 'Field [product.aggregateRating.ratingValue] is invalid: Expected a number from 0 up, such as 4.5, with a dot.';
$countMessage = 'Field [product.aggregateRating.reviewCount] is invalid: Expected a whole number such as 12.';
$ratingMessage = 'Field [product.aggregateRating] is invalid: Expected ratingValue, and reviewCount or ratingCount.';
foreach ([
    ['gtin', ' ', 'Field [product.gtin] must not be empty.'],
    ['gtin', 6223000000000, 'Field [product.gtin] is invalid: Expected a string, int given.'],
    ['mpn', '', 'Field [product.mpn] must not be empty.'],
    ['aggregateRating', 4.5, 'Field [product.aggregateRating] is invalid: Expected an associative array, float given.'],
    ['aggregateRating', ['ratingValue' => 4.5], $ratingMessage],
    ['aggregateRating', ['reviewCount' => 5], $valueMessage],
    ['aggregateRating', ['ratingValue' => ' ', 'reviewCount' => 5], $valueMessage],
    ['aggregateRating', ['ratingValue' => [], 'reviewCount' => 5], $valueMessage],
    ['aggregateRating', ['ratingValue' => '4,5', 'reviewCount' => 5], $valueMessage],
    ['aggregateRating', ['ratingValue' => -1, 'reviewCount' => 5], $valueMessage],
    ['aggregateRating', ['ratingValue' => -4.5, 'reviewCount' => 5], $valueMessage],
    ['aggregateRating', ['ratingValue' => 87, 'reviewCount' => 5], $scaleMessage('87')],
    ['aggregateRating', ['ratingValue' => '5.1', 'reviewCount' => 5], $scaleMessage('5.1')],
    ['aggregateRating', ['ratingValue' => 0, 'reviewCount' => 5], $scaleMessage('0')],
    ['aggregateRating', ['ratingValue' => 11, 'bestRating' => 10, 'reviewCount' => 5], $scaleMessage('11')],
    ['aggregateRating', ['ratingValue' => 4, 'reviewCount' => ''], $countMessage],
    ['aggregateRating', ['ratingValue' => 4, 'reviewCount' => 'many'], $countMessage],
    ['aggregateRating', ['ratingValue' => 4, 'reviewCount' => []], $countMessage],
    ['aggregateRating', ['ratingValue' => 4, 'reviewCount' => -1], $countMessage],
] as [$key, $value, $expected]) {
    try {
        EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', $key => $value]);
        $message = null;
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    productPresetIdentifiersAssertSame($key . ' ' . json_encode($value), $expected, $message);
}

echo "Product preset identifier tests passed\n";
