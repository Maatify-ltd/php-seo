<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;

/*
 * A preset says which type it expects for a value of another type, and reports only a missing value as empty.
 * The message names the field of the preset, also for a value that is not known.
 */

function presetTypeAssertError(string $label, int $code, string $message, callable $callback): void
{
    $actual = null;

    try {
        $callback();
    } catch (SeoInvalidArgumentException $exception) {
        $actual = [$exception->getCode(), $exception->getMessage()];
    }

    if ($actual !== [$code, $message]) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export([$code, $message], true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

/** @param array<string, mixed> $product */
function presetTypeProduct(array $product): callable
{
    return static fn() => SeoPagePresetFactory::product('Mug', null, $product + ['name' => 'Mug']);
}

/** @param array<string, mixed> $offer */
function presetTypeOffer(array $offer): callable
{
    return static fn() => EcommerceSeoPresetFactory::offerLanding('Mug', null, $offer);
}

$service = static fn(mixed $areaServed): callable => static fn() => LocalBusinessSeoPresetFactory::servicePage('Repair', null, ['name' => 'Repair', 'areaServed' => $areaServed], ['name' => 'Shop', 'email' => 'shop@example.com']);
$address = static fn(mixed $address): callable => static fn() => LocalBusinessSeoPresetFactory::locationPage('Shop', null, ['name' => 'Shop', 'address' => $address]);
$items = static fn(mixed $items): callable => static fn() => (new ReflectionMethod(SeoPagePresetFactory::class, 'category'))->invoke(null, 'Mugs', null, $items);

$wrongTypes = [
    ['product.name', 'a string, int given', presetTypeProduct(['name' => 5])],
    ['product.sku', 'a string, int given', presetTypeProduct(['sku' => 123])],
    ['product.availability', 'a string or an ItemAvailabilityEnum case, ' . OfferItemConditionEnum::class . ' given', presetTypeProduct(['availability' => OfferItemConditionEnum::NewCondition])],
    ['product.condition', 'a string or an OfferItemConditionEnum case, ' . ItemAvailabilityEnum::class . ' given', presetTypeProduct(['condition' => ItemAvailabilityEnum::InStock])],
    ['offer.availability', 'a string or an ItemAvailabilityEnum case, bool given', presetTypeOffer(['availability' => true])],
    ['offer.condition', 'a string or an OfferItemConditionEnum case, int given', presetTypeOffer(['condition' => 1])],
    ['offer.seller', 'a string or an associative array, int given', presetTypeOffer(['seller' => 7])],
    ['service.areaServed', 'a string or an associative array, int given', $service(7)],
    ['offer.seller', 'a string or an associative array, list given', presetTypeOffer(['seller' => ['x']])],
    ['service.areaServed', 'a string or an associative array, list given', $service(['x'])],
    ['business.address', 'an associative array, string given', $address('Cairo')],
    ['business.address', 'an associative array, list given', $address(['Cairo'])],
    ['items[0]', 'a string or an associative array, int given', $items([5])],
    ['items[0]', 'a string or an associative array, list given', $items([['https://example.com/mug']])],
    ['items[0]', 'a string or an associative array, ' . ProductJsonLdBuilder::class . ' given', $items([new ProductJsonLdBuilder()])],
    ['author.name', 'a string, array given', static fn() => ContentSeoPresetFactory::authorPage('Sara', null, ['name' => []])],
    ['items[0].url', 'a string, int given', static fn() => SeoPagePresetFactory::category('Mugs', null, [['url' => 5]])],
    ['items[0].name', 'a string, int given', static fn() => SeoPagePresetFactory::category('Mugs', null, [['url' => 'https://example.com/mug', 'name' => 5]])],
    ['robots', 'a string, a list of strings, or a MetaRobotsBuilder, int given', static fn() => SeoPagePresetFactory::generic('Mug', null, ['robots' => 5])],
    ['robots', 'a string, a list of strings, or a MetaRobotsBuilder, bool given', static fn() => EcommerceSeoPresetFactory::searchResults('Mugs', null, [], ['robots' => false])],
    ['canonicalUrl', 'a string, int given', static fn() => SeoPagePresetFactory::generic('Mug', null, ['canonicalUrl' => 5])],
];

foreach ($wrongTypes as [$field, $reason, $callback]) {
    presetTypeAssertError($field . ' of a wrong type', SeoErrorCode::INVALID_VALUE, "Field [{$field}] is invalid: Expected {$reason}.", $callback);
}

foreach (['', null] as $empty) {
    presetTypeAssertError('an empty value', SeoErrorCode::INVALID_EMPTY_FIELD, 'Field [product.name] must not be empty.', presetTypeProduct(['name' => $empty]));
    presetTypeAssertError('an empty item URL', SeoErrorCode::INVALID_EMPTY_FIELD, 'Field [items[0].url] must not be empty.', static fn() => SeoPagePresetFactory::category('Mugs', null, [['url' => $empty]]));
}

foreach (['offer.seller' => presetTypeOffer(['seller' => []]), 'service.areaServed' => $service([]), 'business.address' => $address(null)] as $field => $callback) {
    presetTypeAssertError('an empty ' . $field, SeoErrorCode::INVALID_EMPTY_FIELD, "Field [{$field}] must not be empty.", $callback);
}

foreach (['', ' '] as $blank) {
    presetTypeAssertError('a blank item', SeoErrorCode::INVALID_EMPTY_FIELD, 'Field [items[1]] must not be empty.', $items(['https://example.com/mug', $blank]));
    presetTypeAssertError('a blank item URL', SeoErrorCode::INVALID_EMPTY_FIELD, 'Field [items[0].url] must not be empty.', $items([['url' => $blank]]));
    presetTypeAssertError('a blank item name', SeoErrorCode::INVALID_EMPTY_FIELD, 'Field [items[0].name] must not be empty.', $items([['url' => 'https://example.com/mug', 'name' => $blank]]));
}
if (str_contains(SeoPagePresetFactory::category('Mugs', null, [['url' => 'https://example.com/mug', 'name' => null]])->html, '"name":null')) {
    fwrite(STDERR, "Assertion failed: a null item name is left out\n");
    exit(1);
}

// The default allows indexing, so an empty robots value must not give it.
foreach (['', ' ', null, [], new MetaRobotsBuilder()] as $empty) {
    presetTypeAssertError('empty robots', SeoErrorCode::INVALID_EMPTY_FIELD, 'Field [robots] must not be empty.', static fn() => SeoPagePresetFactory::generic('Mug', null, ['robots' => $empty]));
}

foreach ([[], ['robots' => 'noindex'], ['robots' => ['noindex']], ['robots' => (new MetaRobotsBuilder())->noIndex()]] as $options) {
    $robots = SeoPagePresetFactory::generic('Mug', null, $options)->robots;
    if ($robots !== ($options === [] ? 'index, follow' : 'noindex')) {
        fwrite(STDERR, "Assertion failed: robots of " . json_encode($options) . ", actual: {$robots}\n");
        exit(1);
    }
}

presetTypeAssertError('a missing URL before the last breadcrumb', SeoErrorCode::INVALID_VALUE, 'Field [breadcrumbs] is invalid: Only the last breadcrumb may omit its URL.', static fn() => SeoPagePresetFactory::breadcrumb('Mug', null, [['name' => 'Home', 'url' => null], ['name' => 'Mug', 'url' => null]]));

// The three article presets use the same field names for every key.
foreach ([ContentSeoPresetFactory::article(...), ContentSeoPresetFactory::blogPost(...), ContentSeoPresetFactory::newsArticle(...)] as $articlePreset) {
    $article = ['author' => 'Sara', 'datePublished' => '2026-01-01'];
    foreach (['author', 'datePublished'] as $key) {
        presetTypeAssertError("a missing {$key}", SeoErrorCode::INVALID_EMPTY_FIELD, "Field [article.{$key}] must not be empty.", static fn() => $articlePreset('News', null, array_diff_key($article, [$key => true])));
    }
    foreach (['author', 'datePublished', 'dateModified', 'section'] as $key) {
        presetTypeAssertError("{$key} of a wrong type", SeoErrorCode::INVALID_VALUE, "Field [article.{$key}] is invalid: Expected a string, int given.", static fn() => $articlePreset('News', null, [$key => 5] + $article));
    }
}

$availabilities = implode(', ', array_column(ItemAvailabilityEnum::cases(), 'name'));
$conditions = implode(', ', array_column(OfferItemConditionEnum::cases(), 'name'));
foreach ([
    ['product.availability', "[x] is not one of {$availabilities}.", presetTypeProduct(['availability' => 'x'])],
    ['product.condition', "[x] is not one of {$conditions}.", presetTypeProduct(['condition' => 'x'])],
    ['offer.availability', "[x] is not one of {$availabilities}.", presetTypeOffer(['availability' => 'x'])],
    ['offer.condition', "[x] is not one of {$conditions}.", presetTypeOffer(['condition' => 'x'])],
    ['article.type', '[x] is not one of Article, BlogPosting, NewsArticle. For another type, use generic() with extraSchemas.', static fn() => SeoPagePresetFactory::article('News', null, ['author' => 'Sara', 'datePublished' => '2026-01-01', 'type' => 'x'])],
] as [$field, $reason, $callback]) {
    presetTypeAssertError($field . ' of an unknown value', SeoErrorCode::INVALID_VALUE, "Field [{$field}] is invalid: {$reason}", $callback);
}

echo "Preset value type message tests passed\n";
