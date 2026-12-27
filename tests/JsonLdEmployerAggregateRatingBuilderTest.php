<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\EmployerAggregateRatingJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function employerRatingAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

// The example of Google's employer rating page.
$schema = (new EmployerAggregateRatingJsonLdBuilder())
    ->setItemReviewed(['name' => "World's Best Coffee Shop", 'sameAs' => 'https://example.com'])
    ->setRatingValue(91)
    ->setBestRating(100)
    ->setWorstRating(1)
    ->setRatingCount(10561)
    ->setReviewCount(12)
    ->toArray();
employerRatingAssertSame('the whole rating', [
    '@context' => 'https://schema.org',
    '@type' => 'EmployerAggregateRating',
    'itemReviewed' => ['name' => "World's Best Coffee Shop", 'sameAs' => 'https://example.com', '@type' => 'Organization'],
    'ratingValue' => 91,
    'bestRating' => 100,
    'worstRating' => 1,
    'ratingCount' => 10561,
    'reviewCount' => 12,
], $schema);

$issues = array_filter(
    SeoMetaValidator::validate(['jsonLd' => [$schema]])->toArray()['issues'],
    static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
);
employerRatingAssertSame('no JSON-LD issue', [], $issues);

foreach (['60%', '6 / 10', 4.4] as $value) {
    employerRatingAssertSame('rating value', $value, (new EmployerAggregateRatingJsonLdBuilder())->setRatingValue($value)->get('ratingValue'));
}

$item = static fn(EmployerAggregateRatingJsonLdBuilder $rating): mixed => $rating->toArray()['itemReviewed'];
employerRatingAssertSame('the company as text', ['@type' => 'Organization', 'name' => 'Shop'], $item((new EmployerAggregateRatingJsonLdBuilder())->setItemReviewed('Shop')));
employerRatingAssertSame('the company as a builder', ['@type' => 'Corporation', 'name' => 'Shop'], $item((new EmployerAggregateRatingJsonLdBuilder())->setItemReviewed((new OrganizationJsonLdBuilder('Corporation'))->setName('Shop'))));

echo "JsonLdEmployerAggregateRatingBuilderTest passed.\n";
