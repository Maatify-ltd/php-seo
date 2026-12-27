<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\AggregateOfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\EventJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\EventAttendanceModeEnum;
use Maatify\Seo\JsonLd\Enum\EventStatusTypeEnum;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

/*
 * The setters with a fixed Schema.org value list accept a case, a name, or a URL, and reject everything else.
 */

function schemaOrgEnumAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function schemaOrgEnumAssertRejected(string $label, string $message, callable $callback): void
{
    try {
        $callback();
    } catch (SeoInvalidArgumentException $exception) {
        schemaOrgEnumAssertSame($label, [SeoErrorCode::INVALID_VALUE, true], [$exception->getCode(), str_contains($exception->getMessage(), $message)]);

        return;
    }

    fwrite(STDERR, "Assertion failed: {$label}\nExpected SeoInvalidArgumentException.\n");
    exit(1);
}

$offerOf = static function (ProductJsonLdBuilder $product, string $key): mixed {
    $offer = $product->toArray()['offers'] ?? null;

    return is_array($offer) ? $offer[$key] ?? null : null;
};

/** @var list<array{string, list<ItemAvailabilityEnum|OfferItemConditionEnum|EventStatusTypeEnum|EventAttendanceModeEnum>, callable(string|ItemAvailabilityEnum|OfferItemConditionEnum|EventStatusTypeEnum|EventAttendanceModeEnum): mixed}> $setters */
$setters = [
    ['Offer availability', ItemAvailabilityEnum::cases(), static fn(string|ItemAvailabilityEnum $value): mixed => (new OfferJsonLdBuilder())->setAvailability($value)->get('availability')],
    ['AggregateOffer availability', ItemAvailabilityEnum::cases(), static fn(string|ItemAvailabilityEnum $value): mixed => (new AggregateOfferJsonLdBuilder())->setAvailability($value)->get('availability')],
    ['Product availability', ItemAvailabilityEnum::cases(), static fn(string|ItemAvailabilityEnum $value): mixed => $offerOf((new ProductJsonLdBuilder())->setAvailability($value), 'availability')],
    ['Offer condition', OfferItemConditionEnum::cases(), static fn(string|OfferItemConditionEnum $value): mixed => (new OfferJsonLdBuilder())->setItemCondition($value)->get('itemCondition')],
    ['Product condition', OfferItemConditionEnum::cases(), static fn(string|OfferItemConditionEnum $value): mixed => $offerOf((new ProductJsonLdBuilder())->setCondition($value), 'itemCondition')],
    ['Event status', EventStatusTypeEnum::cases(), static fn(string|EventStatusTypeEnum $value): mixed => (new EventJsonLdBuilder())->setEventStatus($value)->get('eventStatus')],
    ['Event attendance mode', EventAttendanceModeEnum::cases(), static fn(string|EventAttendanceModeEnum $value): mixed => (new EventJsonLdBuilder())->setEventAttendanceMode($value)->get('eventAttendanceMode')],
];

foreach ($setters as [$label, $cases, $set]) {
    foreach ($cases as $case) {
        $url = 'https://schema.org/' . $case->name;
        foreach ([$case, $case->name, $url, 'http://schema.org/' . $case->name] as $value) {
            schemaOrgEnumAssertSame($label . ' ' . $case->name, $url, $set($value));
        }
    }

    foreach (['InStok', '', 'instock', 'https://example.com/InStock', 'https://schema.org/', 'https://schema.org/InStock/', "NewCondition\n"] as $value) {
        schemaOrgEnumAssertRejected($label . ' rejects ' . json_encode($value), $cases[0]->name, static fn() => $set($value));
    }
}

// An event can have more than one status.
schemaOrgEnumAssertSame('event status list', ['https://schema.org/EventMovedOnline', 'https://schema.org/EventRescheduled'], (new EventJsonLdBuilder())->setEventStatus([EventStatusTypeEnum::EventMovedOnline, 'EventRescheduled'])->get('eventStatus'));
schemaOrgEnumAssertRejected('event status list rejects a typo', '[EventMoved]', static fn() => (new EventJsonLdBuilder())->setEventStatus(['EventRescheduled', 'EventMoved']));

try {
    (new EventJsonLdBuilder())->setEventStatus([]);
    schemaOrgEnumAssertSame('an empty event status list is rejected', true, false);
} catch (SeoInvalidArgumentException $exception) {
    schemaOrgEnumAssertSame('an empty event status list', SeoErrorCode::INVALID_EMPTY_FIELD, $exception->getCode());
}

// set() stays open for another vocabulary.
schemaOrgEnumAssertSame('set()', 'https://example.com/Custom', (new OfferJsonLdBuilder())->set('availability', 'https://example.com/Custom')->get('availability'));

// The presets take the same values.
$preset = static fn(mixed $availability, mixed $condition): string => SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'availability' => $availability, 'condition' => $condition])->html;
schemaOrgEnumAssertSame('product preset', $preset('https://schema.org/InStock', 'https://schema.org/NewCondition'), $preset(ItemAvailabilityEnum::InStock, OfferItemConditionEnum::NewCondition));
$offerPreset = static fn(mixed $availability): string => EcommerceSeoPresetFactory::offerLanding('Mug', null, ['availability' => $availability])->html;
schemaOrgEnumAssertSame('offer preset', $offerPreset('https://schema.org/InStock'), $offerPreset(ItemAvailabilityEnum::InStock));
$offerSchema = EcommerceSeoPresetFactory::offerLanding('Mug', null, ['condition' => OfferItemConditionEnum::UsedCondition])->schemas[1]->jsonSerialize();
schemaOrgEnumAssertSame('offer preset condition', 'https://schema.org/UsedCondition', $offerSchema['itemCondition'] ?? null);
schemaOrgEnumAssertRejected('offer preset rejects an unknown condition', 'NewCondition', static fn() => EcommerceSeoPresetFactory::offerLanding('Mug', null, ['condition' => 'Neew']));
schemaOrgEnumAssertRejected('product preset rejects a typo', 'InStock', static fn() => $preset('InStok', 'NewCondition'));

echo "JSON-LD Schema.org enum tests passed\n";
