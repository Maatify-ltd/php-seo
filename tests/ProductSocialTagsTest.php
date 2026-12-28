<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;

/*
 * The `product:*` and `og:price:*` tags of a Facebook catalog, and `fb:app_id`.
 */

function productSocialAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

/**
 * @param array<string, mixed> $product
 * @param array<string, mixed> $options
 * @return array<string, string> the tags whose name starts with `product:`, `og:price:`, or `fb:`
 */
function productSocialTags(array $product, array $options = []): array
{
    $page = EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', ...$product], $options);
    $tags = array_column($page->socialTags, 'content', 'name');
    $tags = array_filter($tags, static fn(string $name): bool => str_starts_with($name, 'product:') || str_starts_with($name, 'og:price:') || str_starts_with($name, 'fb:'), ARRAY_FILTER_USE_KEY);
    foreach ($tags as $name => $content) {
        productSocialAssertSame("{$name} is in the page once", 1, substr_count($page->html, "<meta property=\"{$name}\" content=\"" . htmlspecialchars($content) . '">'));
    }

    return $tags;
}

productSocialAssertSame('the tags of the builder', implode("\n", [
    '<meta property="og:title" content="Mug">',
    '<meta property="product:brand" content="Black &amp; White">',
    '<meta property="product:availability" content="in stock">',
    '<meta property="product:condition" content="new">',
    '<meta property="og:price:amount" content="1500.00">',
    '<meta property="og:price:currency" content="EGP">',
    '<meta property="product:price:amount" content="1500.00">',
    '<meta property="product:price:currency" content="EGP">',
    '<meta property="product:retailer_item_id" content="mug-1">',
    '<meta property="fb:app_id" content="1234567890">',
]), (new OpenGraphBuilder())
    ->setFacebookAppId('1234567890')
    ->setProductRetailerItemId('mug-1')
    ->setProductPrice('1500.00', 'EGP')
    ->setProductCondition('new')
    ->setProductAvailability('in stock')
    ->setProductBrand('Black & White')
    ->setTitle('Mug')
    ->toHtml());

$product = ['sku' => 'SKU-1', 'retailerItemId' => 'mug-1', 'brand' => 'Acme', 'price' => '1500.00', 'currency' => 'EGP', 'availability' => 'InStock', 'condition' => 'NewCondition'];
$tags = [
    'product:brand' => 'Acme',
    'product:availability' => 'in stock',
    'product:condition' => 'new',
    'og:price:amount' => '1500.00',
    'og:price:currency' => 'EGP',
    'product:price:amount' => '1500.00',
    'product:price:currency' => 'EGP',
    'product:retailer_item_id' => 'mug-1',
];
productSocialAssertSame('the product page', $tags, productSocialTags($product));
productSocialAssertSame('the product page with an app', [...$tags, 'fb:app_id' => '123'], productSocialTags($product, ['facebookAppId' => '123']));
productSocialAssertSame('another page with an app', ['fb:app_id'], array_values(array_filter(
    array_column(SeoPagePresetFactory::generic('Home', null, ['facebookAppId' => '123'])->socialTags, 'name'),
    static fn(string $name): bool => !str_starts_with($name, 'og:') && !str_starts_with($name, 'twitter:'),
)));
productSocialAssertSame('the other type name of Pinterest', $tags, productSocialTags($product, ['openGraphType' => 'og:product']));
productSocialAssertSame('a page that is not a product', [], productSocialTags($product, ['openGraphType' => 'website']));
productSocialAssertSame('a blank app ID', [], productSocialTags([], ['facebookAppId' => ' ']));

// The SKU can differ from the ID in the catalog, so it does not become the ID.
productSocialAssertSame('only a SKU', [], productSocialTags(['sku' => 'SKU-1', 'retailerItemId' => null]));
productSocialAssertSame('a price without a currency', [], productSocialTags(['price' => 10]));
productSocialAssertSame('a currency without a price', [], productSocialTags(['currency' => 'USD']));

foreach ([[1500, '1500'], [100.0, '100'], [0.1 + 0.2, '0.3'], [19.99, '19.99'], [1.0E+15, '1000000000000000'], [0, '0'], [1.234, '1.234']] as [$price, $text]) {
    productSocialAssertSame("the price {$text}", $text, productSocialTags(['price' => $price, 'currency' => 'KWD'])['product:price:amount'] ?? null);
}

$availability = [];
foreach (ItemAvailabilityEnum::cases() as $case) {
    $availability[$case->name] = productSocialTags(['availability' => $case])['product:availability'] ?? null;
}
productSocialAssertSame('every availability', [
    'BackOrder' => 'available for order',
    'Discontinued' => 'discontinued',
    'InStock' => 'in stock',
    'InStoreOnly' => null,
    'LimitedAvailability' => 'in stock',
    'MadeToOrder' => 'available for order',
    'OnlineOnly' => 'in stock',
    'OutOfStock' => 'out of stock',
    'PreOrder' => 'preorder',
    'PreSale' => 'preorder',
    'Reserved' => null,
    'SoldOut' => 'out of stock',
], $availability);

$condition = [];
foreach (OfferItemConditionEnum::cases() as $case) {
    $condition[$case->name] = productSocialTags(['condition' => $case])['product:condition'] ?? null;
}
productSocialAssertSame('every condition', ['DamagedCondition' => null, 'NewCondition' => 'new', 'RefurbishedCondition' => 'refurbished', 'UsedCondition' => 'used'], $condition);

foreach ([
    [['retailerItemId' => 12], [], 'Field [product.retailerItemId] is invalid: Expected a string, int given.'],
    [['retailerItemId' => ' '], [], 'Field [product.retailerItemId] must not be empty.'],
    [[], ['facebookAppId' => 123], 'Field [facebookAppId] is invalid: Expected a string, int given.'],
] as [$wrong, $options, $message]) {
    try {
        productSocialTags($wrong, $options);
        $actual = 'no exception';
    } catch (SeoInvalidArgumentException $exception) {
        $actual = $exception->getMessage();
    }
    productSocialAssertSame($message, $message, $actual);
}

echo "Product social tag tests passed\n";
