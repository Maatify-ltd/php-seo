<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\AggregateRatingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\BookJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;

/*
 * ProductJsonLdBuilder also has the method names and value types of the other builders.
 */

function productSharedNamesAssertSame(string $label, mixed $expected, mixed $actual): void
{
    // The order of the keys has no meaning in JSON-LD.
    foreach ([&$expected, &$actual] as &$value) {
        if (is_array($value)) {
            ksort($value);
        }
    }
    unset($value);
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$product = static fn(): ProductJsonLdBuilder => (new ProductJsonLdBuilder())->setName('Mug');

productSharedNamesAssertSame(
    'offer names',
    $product()->setPrice('5')->setCurrency('USD')->setCondition('NewCondition')->toArray(),
    $product()->setPrice('5')->setPriceCurrency('USD')->setItemCondition(OfferItemConditionEnum::NewCondition)->toArray(),
);

$rating = ['@type' => 'AggregateRating', 'ratingValue' => 4.5, 'reviewCount' => 12];
productSharedNamesAssertSame('rating numbers', $rating, $product()->setAggregateRating(4.5, 12)->toArray()['aggregateRating']);
productSharedNamesAssertSame('a whole number', ['ratingValue' => 4.0] + $rating, $product()->setAggregateRating(4, 12)->toArray()['aggregateRating']);
productSharedNamesAssertSame('rating by name', $rating, $product()->setAggregateRating(ratingValue: 4.5, reviewCount: 12)->toArray()['aggregateRating']);
foreach (['typed array' => $rating, 'array' => ['ratingValue' => 4.5, 'reviewCount' => 12], 'builder' => (new AggregateRatingJsonLdBuilder())->setRatingValue(4.5)->setReviewCount(12)] as $label => $value) {
    productSharedNamesAssertSame('rating ' . $label, (new BookJsonLdBuilder())->setAggregateRating($value)->toArray()['aggregateRating'], $product()->setAggregateRating($value)->toArray()['aggregateRating']);
}
try {
    $product()->setAggregateRating(4.5);
    $message = null;
} catch (SeoInvalidArgumentException $exception) {
    $message = $exception->getMessage();
}
productSharedNamesAssertSame('a rating without a count', 'Field [reviewCount] must not be empty.', $message);

$brand = ['@type' => 'Brand', 'name' => 'Acme'];
productSharedNamesAssertSame('brand name', $brand, $product()->setBrand('Acme')->toArray()['brand']);
productSharedNamesAssertSame('brand array', $brand, $product()->setBrand(['name' => 'Acme'])->toArray()['brand']);
productSharedNamesAssertSame('brand builder', ['@type' => 'Organization', 'name' => 'Acme'], $product()->setBrand((new OrganizationJsonLdBuilder())->setName('Acme')->remove('@context'))->toArray()['brand']);

$review = ['@type' => 'Review', 'reviewBody' => 'Good'];
productSharedNamesAssertSame('review', $review, $product()->addReview('Sara', 5, 'Old')->setReview(['reviewBody' => 'Good'])->toArray()['review']);
productSharedNamesAssertSame('a review after another', 2, count((array) $product()->setReview($review)->addReview('Sara', 5, 'Great')->toArray()['review']));

echo "Product builder shared name tests passed\n";
