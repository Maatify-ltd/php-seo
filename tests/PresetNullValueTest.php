<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

/*
 * A record of an application has null in the place of a missing value. A page preset gives the same page for it as without the key.
 */

function presetNullAssert(string $label, bool $condition): void
{
    if (!$condition) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

/**
 * @param array<string, mixed> $data
 * @param array<string, mixed> $options
 */
function presetNullPage(string $preset, array $data, array $options): SeoPagePresetOutputDTO
{
    $article = $data + ['author' => 'Sara', 'datePublished' => '2026-01-01'];
    $business = ['name' => 'Shop', 'telephone' => '1'];

    return match ($preset) {
        'generic' => SeoPagePresetFactory::generic('T', null, $options),
        'home' => SeoPagePresetFactory::home('T', null, $options),
        'category' => SeoPagePresetFactory::category('T', null, [], $options),
        'breadcrumb' => SeoPagePresetFactory::breadcrumb('T', null, [['name' => 'Home', 'url' => null]], $options),
        'searchResults' => EcommerceSeoPresetFactory::searchResults('T', null, [], $options),
        'product' => SeoPagePresetFactory::product('T', null, $data + ['name' => 'Mug'], $options),
        'offerLanding' => EcommerceSeoPresetFactory::offerLanding('T', null, $data, $options),
        'article' => SeoPagePresetFactory::article('T', null, $article, $options),
        'content article' => ContentSeoPresetFactory::article('T', null, $article, $options),
        'blogPost' => ContentSeoPresetFactory::blogPost('T', null, $article, $options),
        'newsArticle' => ContentSeoPresetFactory::newsArticle('T', null, $article, $options),
        'authorPage' => ContentSeoPresetFactory::authorPage('T', null, $data, $options),
        'businessHome' => LocalBusinessSeoPresetFactory::businessHome('T', null, $data + $business, $options),
        'servicePage' => LocalBusinessSeoPresetFactory::servicePage('T', null, $data + ['name' => 'Repair'], $business, $options),
        'contactPage' => LocalBusinessSeoPresetFactory::contactPage('T', null, $business, $data, $options),
        default => throw new LogicException($preset),
    };
}

$canonical = ['canonicalUrl' => 'https://example.com/a'];
$options = array_fill_keys([
    'canonicalUrl', 'canonicalBaseUrl', 'canonicalPath', 'queryParams', 'allowedQueryParams', 'imageUrl', 'imageAlt', 'siteName', 'locale',
    'openGraphType', 'twitterCard', 'twitterSite', 'twitterCreator', 'breadcrumbs', 'extraSchemas', 'hreflang', 'facebookAppId', 'imageWidth',
    'imageHeight', 'alternateLocales', 'crawlerRobots',
], null);
$productNull = array_fill_keys([
    'sku', 'retailerItemId', 'itemGroupId', 'gtin', 'mpn', 'brand', 'category', 'googleProductCategory', 'gender', 'isbn', 'customLabels',
    'facebookCondition', 'price', 'currency', 'salePrice', 'salePriceStart', 'salePriceEnd', 'availability', 'condition', 'image', 'aggregateRating',
    'pinterest',
], null);
$articleNull = array_fill_keys(['type', 'publisher', 'dateModified', 'image', 'section'], null);
$businessNull = array_fill_keys(['email', 'logo', 'priceRange', 'address'], null);

$presets = [
    'generic' => [],
    'home' => [],
    'category' => [],
    'breadcrumb' => [],
    'searchResults' => [],
    'product' => $productNull,
    'offerLanding' => array_fill_keys(['price', 'currency', 'availability', 'condition', 'seller'], null),
    'article' => $articleNull,
    'content article' => $articleNull,
    'blogPost' => $articleNull,
    'newsArticle' => $articleNull,
    'authorPage' => ['name' => null],
    'businessHome' => $businessNull,
    'servicePage' => ['serviceType' => null, 'areaServed' => null],
    'contactPage' => ['contactType' => null],
];

foreach ($presets as $name => $dataNull) {
    $plain = json_encode(presetNullPage($name, [], []), JSON_THROW_ON_ERROR);
    foreach (array_keys($options) as $option) {
        presetNullAssert("{$name} without {$option}", json_encode(presetNullPage($name, [], [$option => null]), JSON_THROW_ON_ERROR) === $plain);
    }
    foreach (array_keys($dataNull) as $key) {
        presetNullAssert("{$name} without the value {$key}", json_encode(presetNullPage($name, [$key => null], []), JSON_THROW_ON_ERROR) === $plain);
    }
    presetNullAssert("{$name} without any value", json_encode(presetNullPage($name, $dataNull, $options), JSON_THROW_ON_ERROR) === $plain);
    presetNullAssert("{$name} beside a canonical URL", json_encode(presetNullPage($name, $dataNull, $canonical + $options), JSON_THROW_ON_ERROR) === json_encode(presetNullPage($name, [], $canonical), JSON_THROW_ON_ERROR));

    // The default allows indexing, so a lost rule must not become it.
    try {
        presetNullPage($name, [], ['robots' => null]);
        $code = null;
    } catch (SeoInvalidArgumentException $exception) {
        $code = $exception->getCode();
    }
    presetNullAssert("{$name} refuses null for robots", $code === SeoErrorCode::INVALID_EMPTY_FIELD);
}

// The same inside a nested record: a value that is null is left out, and a record without any value does not count.
$records = [
    ['businessHome', 'address', ['streetAddress' => '1 Nile St'], ['addressRegion' => null, 'geo' => ['latitude' => null]]],
    ['servicePage', 'areaServed', ['name' => 'Giza'], ['url' => null]],
    ['offerLanding', 'seller', ['@type' => 'Person', 'name' => 'Mona'], ['email' => null]],
    ['article', 'publisher', ['name' => 'Example'], ['url' => null]],
    ['product', 'aggregateRating', ['ratingValue' => 4.5, 'reviewCount' => 12], ['bestRating' => null, 'worstRating' => null, 'ratingCount' => null]],
];
foreach ($records as [$name, $key, $values, $nulls]) {
    presetNullAssert("{$name} without a part of {$key}", json_encode(presetNullPage($name, [$key => $values + $nulls], []), JSON_THROW_ON_ERROR) === json_encode(presetNullPage($name, [$key => $values], []), JSON_THROW_ON_ERROR));
    foreach ([$nulls, ['@type' => 'Thing'] + $nulls] as $empty) {
        presetNullAssert("{$name} without any part of {$key}", json_encode(presetNullPage($name, [$key => $empty], []), JSON_THROW_ON_ERROR) === json_encode(presetNullPage($name, [], []), JSON_THROW_ON_ERROR));
    }
}

// Null leaves a list inside a record too, and a list or record of which nothing is left.
$publisher = ['name' => 'Example', 'sameAs' => ['https://example.com/a', null], 'contactPoint' => [['telephone' => '1', 'email' => null], ['email' => null]], 'award' => [null]];
$expected = ['name' => 'Example', 'sameAs' => ['https://example.com/a'], 'contactPoint' => [['telephone' => '1']]];
presetNullAssert('null in a list of a record', json_encode(presetNullPage('article', ['publisher' => $publisher], []), JSON_THROW_ON_ERROR) === json_encode(presetNullPage('article', ['publisher' => $expected], []), JSON_THROW_ON_ERROR));

// A record that contains itself gives the exception of the package, not an endless loop.
$loop = ['name' => 'Example'];
$loop['parent'] = &$loop;
try {
    presetNullPage('article', ['publisher' => $loop], []);
    presetNullAssert('a record that contains itself throws', false);
} catch (JsonLdBuildException) {
}

// An empty address does not replace the address, telephone, or email that a business needs.
try {
    LocalBusinessSeoPresetFactory::businessHome('T', null, ['name' => 'Shop', 'address' => ['streetAddress' => null]]);
    presetNullAssert('a business without any contact throws', false);
} catch (SeoInvalidArgumentException) {
}

// An option that is null does not hide that the options are in the place of the data.
foreach (['offerLanding', 'authorPage', 'contactPage'] as $name) {
    try {
        presetNullPage($name, $canonical, ['imageUrl' => null]);
        presetNullAssert("{$name} refuses an option in the data", false);
    } catch (SeoInvalidArgumentException) {
    }
}

// A parent URL works when the full URL is null, and the image of the product replaces a sharing image that is null.
$page = SeoPagePresetFactory::product('T', null, ['name' => 'Mug', 'image' => 'https://example.com/mug.jpg'], ['canonicalUrl' => null, 'canonicalBaseUrl' => 'https://example.com', 'canonicalPath' => '/mug', 'imageUrl' => null]);
presetNullAssert('the canonical URL is joined', $page->canonicalUrl === 'https://example.com/mug');
presetNullAssert('the image of the product is shared', str_contains($page->html, '<meta property="og:image" content="https://example.com/mug.jpg">'));

try {
    SeoPagePresetFactory::generic('T', null, ['canonicalURL' => null]);
    presetNullAssert('a wrong name throws, also with null', false);
} catch (SeoInvalidArgumentException) {
}

echo "Preset null value tests passed\n";
