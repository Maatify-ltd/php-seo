<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\ReviewJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\VacationRentalJsonLdBuilder;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function vacationRentalAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

// The example of Google's vacation rental page.
$images = array_map(static fn(int $number): string => "https://example.com/unit_image{$number}.png", range(1, 8));
$schema = (new VacationRentalJsonLdBuilder())
    ->setName('My Beautiful Vacation Rental')
    ->setDescription('A great home')
    ->setUrl('https://example.com/rentals/1')
    ->setIdentifier('abc123')
    ->setAdditionalType('HolidayVillageRental')
    ->setImage($images)
    ->setBrand('brandIdName')
    ->setAddress(['addressCountry' => 'US', 'addressLocality' => 'Mountain View'])
    ->setGeo('42.12340', 101.12345)
    ->setCheckinTime('18:00:00+08:00')
    ->setCheckoutTime('11:00:00+08:00')
    ->setKnowsLanguage(['en-US', 'fr-FR'])
    ->setContainsPlace([
        'additionalType' => 'EntirePlace',
        'bed' => [['numberOfBeds' => 1, 'typeOfBed' => 'Queen'], ['numberOfBeds' => 2, 'typeOfBed' => 'Single']],
        'occupancy' => ['value' => 2],
        'amenityFeature' => [['name' => 'ac', 'value' => true], ['name' => 'poolType', 'value' => 'Outdoor']],
        'floorSize' => ['value' => 75, 'unitCode' => 'MTK'],
        'numberOfBathroomsTotal' => 1,
    ])
    ->setAggregateRating(['ratingValue' => 4.5, 'ratingCount' => 10, 'bestRating' => 5])
    ->setReview(['reviewRating' => ['ratingValue' => 4, 'bestRating' => 5], 'author' => ['name' => 'Lillian Ruiz'], 'datePublished' => '2024-12-01', 'contentReferenceTime' => '2024-11-17'])
    ->addReview(['reviewRating' => ['ratingValue' => 5], 'author' => ['@type' => 'Organization', 'name' => 'Travel Club'], 'datePublished' => '2024-10-01'])
    ->toArray();
vacationRentalAssertSame('the whole listing', [
    '@context' => 'https://schema.org',
    '@type' => 'VacationRental',
    'name' => 'My Beautiful Vacation Rental',
    'description' => 'A great home',
    'url' => 'https://example.com/rentals/1',
    'identifier' => 'abc123',
    'additionalType' => 'HolidayVillageRental',
    'image' => $images,
    'brand' => ['@type' => 'Brand', 'name' => 'brandIdName'],
    'address' => ['addressCountry' => 'US', 'addressLocality' => 'Mountain View', '@type' => 'PostalAddress'],
    'geo' => ['@type' => 'GeoCoordinates', 'latitude' => '42.12340', 'longitude' => 101.12345],
    'checkinTime' => '18:00:00+08:00',
    'checkoutTime' => '11:00:00+08:00',
    'knowsLanguage' => ['en-US', 'fr-FR'],
    'containsPlace' => [
        'additionalType' => 'EntirePlace',
        'bed' => [['numberOfBeds' => 1, 'typeOfBed' => 'Queen', '@type' => 'BedDetails'], ['numberOfBeds' => 2, 'typeOfBed' => 'Single', '@type' => 'BedDetails']],
        'occupancy' => ['value' => 2, '@type' => 'QuantitativeValue'],
        'amenityFeature' => [['name' => 'ac', 'value' => true, '@type' => 'LocationFeatureSpecification'], ['name' => 'poolType', 'value' => 'Outdoor', '@type' => 'LocationFeatureSpecification']],
        'floorSize' => ['value' => 75, 'unitCode' => 'MTK', '@type' => 'QuantitativeValue'],
        'numberOfBathroomsTotal' => 1,
        '@type' => 'Accommodation',
    ],
    'aggregateRating' => ['ratingValue' => 4.5, 'ratingCount' => 10, 'bestRating' => 5, '@type' => 'AggregateRating'],
    'review' => [
        ['reviewRating' => ['ratingValue' => 4, 'bestRating' => 5, '@type' => 'Rating'], 'author' => ['name' => 'Lillian Ruiz', '@type' => 'Person'], 'datePublished' => '2024-12-01', 'contentReferenceTime' => '2024-11-17', '@type' => 'Review'],
        ['reviewRating' => ['ratingValue' => 5, '@type' => 'Rating'], 'author' => ['@type' => 'Organization', 'name' => 'Travel Club'], 'datePublished' => '2024-10-01', '@type' => 'Review'],
    ],
], $schema);

$issues = array_filter(
    SeoMetaValidator::validate(['jsonLd' => [$schema]])->toArray()['issues'],
    static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
);
vacationRentalAssertSame('no JSON-LD issue', [], $issues);

// A review can be a builder, alone or next to an array.
$review = (new ReviewJsonLdBuilder())->setReviewBody('Great');
$listing = (new VacationRentalJsonLdBuilder())->setReview([$review])->addReview($review)->addReview(['reviewBody' => 'Good'])->toArray();
vacationRentalAssertSame('reviews as builders', [['@type' => 'Review', 'reviewBody' => 'Great'], ['@type' => 'Review', 'reviewBody' => 'Great'], ['reviewBody' => 'Good', '@type' => 'Review']], $listing['review']);
// A home or a review with a more specific type gets the types inside it too.
vacationRentalAssertSame('a house', ['@type' => 'House', 'occupancy' => ['value' => 4, '@type' => 'QuantitativeValue'], 'bed' => [['typeOfBed' => 'Queen', '@type' => 'BedDetails']]], (new VacationRentalJsonLdBuilder())->setContainsPlace(['@type' => 'House', 'occupancy' => ['value' => 4], 'bed' => [['typeOfBed' => 'Queen']]])->get('containsPlace'));
vacationRentalAssertSame('a user review', [['@type' => 'UserReview', 'author' => ['name' => 'Mary', '@type' => 'Person']]], (new VacationRentalJsonLdBuilder())->addReview(['@type' => 'UserReview', 'author' => ['name' => 'Mary']])->get('review'));
// A bed can be text, and a type that is already there stays.
$place = ['@type' => ['House', 'Accommodation'], 'bed' => 'Queen', 'occupancy' => ['value' => 2]];
vacationRentalAssertSame('own type of the home', [...$place, 'occupancy' => ['value' => 2, '@type' => 'QuantitativeValue']], (new VacationRentalJsonLdBuilder())->setContainsPlace($place)->get('containsPlace'));

echo "JsonLdVacationRentalBuilderTest passed.\n";
