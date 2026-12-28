<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Common\Service\SchemaLiteral;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\AggregateOfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

/* A price is stored as text, and two prices are compared digit by digit. */

function priceTextAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

foreach ([[19.99, '19.99'], [0.1 + 0.2, '0.3'], [20, '20'], ['19.90', '19.90'], [1.0E+15, '1000000000000000'], [-0.0, '0'], [100.0, '100'], [0.0000001, '0'], [1234567890123.45, '1234567890123.45'], [8589934592.33, '8589934592.33'], [98765432109.87, '98765432109.87'], [1.2345678, '1.234568'], [19.9, '19.9']] as [$price, $expected]) {
    priceTextAssertSame('Offer ' . $expected, $expected, (new OfferJsonLdBuilder())->setPrice($price)->toArray()['price'] ?? null);
    $offers = (new ProductJsonLdBuilder())->setPrice($price)->toArray()['offers'] ?? null;
    priceTextAssertSame('Product ' . $expected, $expected, is_array($offers) ? $offers['price'] ?? null : null);
    $range = (new AggregateOfferJsonLdBuilder())->setLowPrice($price)->setHighPrice($price)->toArray();
    priceTextAssertSame('AggregateOffer ' . $expected, [$expected, $expected], [$range['lowPrice'] ?? null, $range['highPrice'] ?? null]);
}

foreach ([INF, NAN] as $price) {
    try {
        (new OfferJsonLdBuilder())->setPrice($price);
        priceTextAssertSame('INF and NAN', 'an exception', 'no exception');
    } catch (SeoInvalidArgumentException $exception) {
        priceTextAssertSame('the field name', true, str_contains($exception->getMessage(), '[price]'));
    }
}

foreach ([['9', '10', -1], ['10.5', '10.50', 0], ['010', '10', 0], ['0.10', '0.09', 1], ['0', '0.00', 0], ['10', '10.01', -1], ['99999999999999999999.01', '99999999999999999999.02', -1]] as [$first, $second, $expected]) {
    priceTextAssertSame("{$first} and {$second}", $expected, SchemaLiteral::comparePrices($first, $second) <=> 0);
    priceTextAssertSame("{$second} and {$first}", -$expected, SchemaLiteral::comparePrices($second, $first) <=> 0);
}

// These two prices are the same float, so only a comparison of the text finds the discount.
$output = SeoPagePresetFactory::product(
    'Mug',
    null,
    ['name' => 'Mug', 'price' => '99999999999999999.02', 'salePrice' => '99999999999999999.01', 'currency' => 'EGP'],
    ['canonicalUrl' => 'https://example.com/mug'],
);
priceTextAssertSame('the exact sale price', true, str_contains($output->html, '99999999999999999.01'));

echo "Price text tests passed\n";
