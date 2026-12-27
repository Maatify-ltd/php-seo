<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ShippingServiceJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\FulfillmentTypeEnum;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function shippingServiceAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

$days = ['https://schema.org/Monday', 'https://schema.org/Tuesday'];
$service = (new ShippingServiceJsonLdBuilder())
    ->setName('Standard shipping')
    ->setDescription('Delivery to the door')
    ->setFulfillmentType(FulfillmentTypeEnum::FulfillmentTypeDelivery)
    ->setHandlingTime(['businessDays' => $days, 'cutoffTime' => '22:30:00-05:00', 'duration' => ['minValue' => 0, 'maxValue' => 2, 'unitCode' => 'DAY']])
    ->setShippingConditions([
        [
            'shippingOrigin' => ['addressCountry' => 'US'],
            'shippingDestination' => [['addressCountry' => 'US', 'addressRegion' => ['NY']], ['addressCountry' => 'CA']],
            'numItems' => ['maxValue' => 5],
            'orderValue' => ['minValue' => 0, 'maxValue' => 29.99, 'currency' => 'USD'],
            'weight' => ['maxValue' => 20, 'unitCode' => 'LBR'],
            'width' => ['maxValue' => 50, 'unitCode' => 'CMT'],
            'height' => ['maxValue' => 50, 'unitCode' => 'CMT'],
            'depth' => ['maxValue' => 50, 'unitCode' => 'CMT'],
            'shippingRate' => ['value' => 3.49, 'currency' => 'USD'],
            'transitTime' => ['businessDays' => $days, 'duration' => ['maxValue' => 2, 'unitCode' => 'DAY']],
            'seasonalOverride' => ['validFrom' => '2026-11-20', 'validThrough' => '2026-11-30'],
        ],
        ['shippingRate' => ['orderPercentage' => 0.1]],
    ])
    ->addShippingConditions(['shippingRate' => ['weightPercentage' => 0]])
    ->addShippingConditions(['doesNotShip' => true, 'shippingDestination' => ['@id' => '#remote']])
    ->setValidForMemberTier([['name' => 'silver', 'isTierOf' => ['name' => 'member-plus']], ['@id' => '#gold']]);
$region = static fn(array $region): array => [...$region, '@type' => 'DefinedRegion'];
$quantity = static fn(array $quantity): array => [...$quantity, '@type' => 'QuantitativeValue'];
$expected = [
    '@type' => 'ShippingService',
    'name' => 'Standard shipping',
    'description' => 'Delivery to the door',
    'fulfillmentType' => 'https://schema.org/FulfillmentTypeDelivery',
    'handlingTime' => ['businessDays' => $days, 'cutoffTime' => '22:30:00-05:00', 'duration' => $quantity(['minValue' => 0, 'maxValue' => 2, 'unitCode' => 'DAY']), '@type' => 'ServicePeriod'],
    'shippingConditions' => [
        [
            'shippingOrigin' => $region(['addressCountry' => 'US']),
            'shippingDestination' => [$region(['addressCountry' => 'US', 'addressRegion' => ['NY']]), $region(['addressCountry' => 'CA'])],
            'numItems' => $quantity(['maxValue' => 5]),
            'orderValue' => ['minValue' => 0, 'maxValue' => 29.99, 'currency' => 'USD', '@type' => 'MonetaryAmount'],
            'weight' => $quantity(['maxValue' => 20, 'unitCode' => 'LBR']),
            'width' => $quantity(['maxValue' => 50, 'unitCode' => 'CMT']),
            'height' => $quantity(['maxValue' => 50, 'unitCode' => 'CMT']),
            'depth' => $quantity(['maxValue' => 50, 'unitCode' => 'CMT']),
            'shippingRate' => ['value' => 3.49, 'currency' => 'USD', '@type' => 'MonetaryAmount'],
            'transitTime' => ['businessDays' => $days, 'duration' => $quantity(['maxValue' => 2, 'unitCode' => 'DAY']), '@type' => 'ServicePeriod'],
            'seasonalOverride' => ['validFrom' => '2026-11-20', 'validThrough' => '2026-11-30', '@type' => 'OpeningHoursSpecification'],
            '@type' => 'ShippingConditions',
        ],
        ['shippingRate' => ['orderPercentage' => 0.1, '@type' => 'ShippingRateSettings'], '@type' => 'ShippingConditions'],
        ['shippingRate' => ['weightPercentage' => 0, '@type' => 'ShippingRateSettings'], '@type' => 'ShippingConditions'],
        ['doesNotShip' => true, 'shippingDestination' => ['@id' => '#remote'], '@type' => 'ShippingConditions'],
    ],
    'validForMemberTier' => [['name' => 'silver', 'isTierOf' => ['name' => 'member-plus', '@type' => 'MemberProgram'], '@type' => 'MemberProgramTier'], ['@id' => '#gold']],
];
shippingServiceAssertSame('the whole service', ['@context' => 'https://schema.org', ...$expected], $service->toArray());

$store = OrganizationJsonLdBuilder::onlineStore()->setName('Shop')->setHasShippingService([$service])->toArray();
shippingServiceAssertSame('in a store', [$expected], $store['hasShippingService']);
$issues = array_filter(
    SeoMetaValidator::validate(['jsonLd' => [$store, $service->toArray()]])->toArray()['issues'],
    static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
);
shippingServiceAssertSame('no JSON-LD issue', [], $issues);

shippingServiceAssertSame('a postal code range and business days as nodes', [
    'shippingDestination' => ['postalCodeRange' => ['postalCodeBegin' => '1', '@type' => 'PostalCodeRangeSpecification'], '@type' => 'DefinedRegion'],
    'transitTime' => ['businessDays' => ['dayOfWeek' => $days, '@type' => 'OpeningHoursSpecification'], '@type' => 'ServicePeriod'],
    '@type' => 'https://schema.org/ShippingConditions',
], (new ShippingServiceJsonLdBuilder())->setShippingConditions([
    'shippingDestination' => ['postalCodeRange' => ['postalCodeBegin' => '1']],
    'transitTime' => ['businessDays' => ['dayOfWeek' => $days]],
    '@type' => 'https://schema.org/ShippingConditions',
])->get('shippingConditions'));

// Types that are already there stay, also in a node with more than one type.
$own = ['@type' => ['ShippingConditions', 'Thing'], 'shippingRate' => ['@type' => 'Custom', 'orderPercentage' => 0.1], 'weight' => ['maxValue' => 1]];
shippingServiceAssertSame('own types', [...$own, 'weight' => ['maxValue' => 1, '@type' => 'QuantitativeValue']], (new ShippingServiceJsonLdBuilder())->setShippingConditions($own)->get('shippingConditions'));

shippingServiceAssertSame('fulfillment names', ['FulfillmentTypeCollectionPoint', 'FulfillmentTypeDelivery', 'FulfillmentTypePickupDropoff', 'FulfillmentTypePickupInStore', 'FulfillmentTypeScheduledDelivery'], array_column(FulfillmentTypeEnum::cases(), 'name'));
foreach (FulfillmentTypeEnum::cases() as $case) {
    foreach ([$case, $case->name, 'https://schema.org/' . $case->name] as $value) {
        shippingServiceAssertSame($case->name, 'https://schema.org/' . $case->name, (new ShippingServiceJsonLdBuilder())->setFulfillmentType($value)->get('fulfillmentType'));
    }
}
try {
    (new ShippingServiceJsonLdBuilder())->setFulfillmentType('Delivery');
    throw new RuntimeException('An unknown fulfillment type must be rejected.');
} catch (SeoInvalidArgumentException $exception) {
    shippingServiceAssertSame('the code of an unknown fulfillment type', SeoErrorCode::INVALID_VALUE, $exception->getCode());
}

echo "JsonLdShippingServiceBuilderTest passed.\n";
