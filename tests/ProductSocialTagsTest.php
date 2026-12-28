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
 * @return array<string, string> the tags of Facebook: `og:price:amount`, `og:price:currency`, and the names that start with `product:` or `fb:`
 */
function productSocialTags(array $product, array $options = []): array
{
    $page = EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', ...$product], $options);
    $tags = array_column($page->socialTags, 'content', 'name');
    $tags = array_filter($tags, static fn(string $name): bool => str_starts_with($name, 'product:') || in_array($name, ['og:price:amount', 'og:price:currency'], true) || str_starts_with($name, 'fb:'), ARRAY_FILTER_USE_KEY);
    foreach ($tags as $name => $content) {
        productSocialAssertSame("{$name} is in the page once", 1, substr_count($page->html, "<meta property=\"{$name}\" content=\"" . htmlspecialchars($content) . '">'));
    }

    return $tags;
}

/**
 * @param array<string, mixed> $product
 * @return array<string, mixed>
 */
function productSocialSchema(array $product): array
{
    return EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', ...$product])->schemas[0]->jsonSerialize();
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
    '<meta property="og:brand" content="Black &amp; White">',
    '<meta property="og:availability" content="instock">',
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
$catalog = ['itemGroupId' => 'mugs', 'gtin' => '4011200296908', 'googleProductCategory' => 'Home & Garden', 'category' => 'Mugs'];
$sale = ['salePrice' => 1200.5, 'salePriceStart' => '2026-11-20T08:00:30Z', 'salePriceEnd' => '2026-11-30T23:59:59+14:00'];
productSocialAssertSame('a sale and the optional catalog tags', [
    ...array_diff_key($tags, ['product:retailer_item_id' => '']),
    'product:sale_price:amount' => '1200.5',
    'product:sale_price:currency' => 'EGP',
    'product:sale_price_dates:start' => '2026-11-20T08:00+00:00',
    'product:sale_price_dates:end' => '2026-11-30T23:59+14:00',
    'product:retailer_item_id' => 'mug-1',
    'product:item_group_id' => 'mugs',
    'product:gtin' => '4011200296908',
    'product:category' => 'Home & Garden',
], productSocialTags([...$product, ...$catalog, ...$sale]));
productSocialAssertSame('a gtin with a dash has no tag', $tags, productSocialTags([...$product, 'gtin' => '978-3-16-148410-0']));
productSocialAssertSame('a sale without dates', [...array_diff_key($tags, ['product:retailer_item_id' => '']), 'product:sale_price:amount' => '1200', 'product:sale_price:currency' => 'EGP', 'product:retailer_item_id' => 'mug-1'], productSocialTags([...$product, 'salePrice' => '1200', 'salePriceStart' => null, 'salePriceEnd' => null]));

$withSale = productSocialSchema([...$product, ...$catalog, ...$sale]);
productSocialAssertSame('the IDs in the JSON-LD', ['mug-1', 'mugs', 'Mugs'], [$withSale['productID'] ?? null, $withSale['inProductGroupWithID'] ?? null, $withSale['category'] ?? null]);
productSocialAssertSame('the offer of a sale', [
    '@type' => 'Offer',
    'priceCurrency' => 'EGP',
    'price' => '1200.5',
    'availability' => 'https://schema.org/InStock',
    'itemCondition' => 'https://schema.org/NewCondition',
    'validFrom' => '2026-11-20T08:00:30Z',
    'priceValidUntil' => '2026-11-30T23:59:59+14:00',
    'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'priceType' => 'https://schema.org/StrikethroughPrice', 'price' => '1500.00', 'priceCurrency' => 'EGP'],
], $withSale['offers']);
foreach (['currency' => ['currency' => 'EGP'], 'price' => ['price' => 10]] as $given => $data) {
    $message = '';
    try {
        productSocialTags(['salePrice' => 9, ...$data]);
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    productSocialAssertSame("a sale with only the {$given}", true, str_contains($message, 'It needs product.price'));
}
$plainOffer = ['@type' => 'Offer', 'priceCurrency' => 'EGP', 'price' => '1500.00', 'availability' => 'https://schema.org/InStock', 'itemCondition' => 'https://schema.org/NewCondition'];
productSocialAssertSame('the offer of a sale without dates', [...$plainOffer, 'price' => '9', 'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'priceType' => 'https://schema.org/StrikethroughPrice', 'price' => '1500.00', 'priceCurrency' => 'EGP']], productSocialSchema([...$product, 'salePrice' => 9])['offers']);
foreach ([0, '0.00', null] as $none) {
    $data = [...$product, 'salePrice' => $none, 'salePriceEnd' => '2026-11-30T23:59Z'];
    productSocialAssertSame('no sale, in the tags', $tags, productSocialTags($data));
    productSocialAssertSame('no sale, in the JSON-LD', $plainOffer, productSocialSchema($data)['offers']);
}
productSocialAssertSame('a large sale price', '1000000000000000', productSocialTags([...$product, 'price' => 2.0E+15, 'salePrice' => 1.0E+15])['product:sale_price:amount'] ?? null);
// The end is later as a moment, but not as text.
productSocialAssertSame('dates with different offsets', '2026-11-20T08:00+00:00', productSocialTags([...$product, 'salePrice' => 9, 'salePriceStart' => '2026-11-20T10:00+05:00', 'salePriceEnd' => '2026-11-20T08:00+00:00'])['product:sale_price_dates:end'] ?? null);
productSocialAssertSame('the offer without a sale', ['@type' => 'Offer', 'priceCurrency' => 'EGP', 'price' => '1500.00', 'availability' => 'https://schema.org/InStock', 'itemCondition' => 'https://schema.org/NewCondition'], productSocialSchema($product)['offers']);

$optional = ['mpn' => 'M-1', 'gender' => 'unisex', 'isbn' => '978-3-16-148410-0', 'customLabels' => ['Summer', str_repeat('ص', 100), 'c', 'd', 'e'], 'facebookCondition' => 'used_like_new', 'condition' => 'UsedCondition'];
productSocialAssertSame('the other optional tags', [
    ...$tags,
    'product:condition' => 'used_like_new',
    'product:mfr_part_no' => 'M-1',
    'product:gender' => 'unisex',
    'product:isbn' => '9783161484100',
    'product:custom_label_0' => 'Summer',
    'product:custom_label_1' => str_repeat('ص', 100),
    'product:custom_label_2' => 'c',
    'product:custom_label_3' => 'd',
    'product:custom_label_4' => 'e',
], productSocialTags([...$product, ...$optional]));
productSocialAssertSame('null is a missing value', $tags, productSocialTags([...$product, 'mpn' => null, 'gender' => null, 'isbn' => null, 'customLabels' => null, 'facebookCondition' => null]));
productSocialAssertSame('an ISBN of 10 characters has no tag', $tags, productSocialTags([...$product, 'isbn' => '3-16-148410-X']));
foreach (["978\u{2011}3\u{2011}16\u{2011}148410\u{2011}0", '978 3 16 148410 0'] as $isbn) {
    productSocialAssertSame('an ISBN with other separators', '9783161484100', productSocialTags(['isbn' => $isbn])['product:isbn'] ?? null);
}
productSocialAssertSame('a label of two lines', "a\nb", productSocialTags(['customLabels' => ["a\nb"]])['product:custom_label_0'] ?? null);
foreach (['female', 'male', 'unisex'] as $gender) {
    productSocialAssertSame("gender {$gender}", $gender, productSocialTags(['gender' => $gender])['product:gender'] ?? null);
}
foreach (['new', 'refurbished', 'used', 'used_like_new', 'used_good', 'used_fair', 'open_box_new', 'cpo'] as $word) {
    productSocialAssertSame("condition {$word}", $word, productSocialTags(['facebookCondition' => $word])['product:condition'] ?? null);
}
productSocialAssertSame('a condition of Facebook only', 'open_box_new', productSocialTags(['facebookCondition' => 'open_box_new'])['product:condition'] ?? null);

foreach ([
    'gender' => ['gender' => 'women'],
    'facebookCondition' => ['facebookCondition' => 'like new'],
    'isbn' => ['isbn' => 9783161484100],
    'customLabels' => ['customLabels' => ['a', 'b', 'c', 'd', 'e', 'f']],
    'customLabels, too long' => ['customLabels' => [str_repeat('a', 101)]],
    'customLabels, no list' => ['customLabels' => 'Summer'],
    'image.url' => ['image' => [['url' => '/a.jpg']]],
    'customLabels, blank' => ['customLabels' => ['a', ' ']],
    'customLabels, not UTF-8' => ['customLabels' => ["\xff"]],
    'image.alt' => ['image' => ['url' => 'https://example.com/a.jpg', 'alt' => 123]],
    'image.alt, repeated image' => ['image' => [['url' => 'https://example.com/a.jpg', 'alt' => 'A'], ['url' => 'https://example.com/a.jpg', 'alt' => 123]]],
    'image' => ['image' => ['src' => 'https://example.com/a.jpg']],
    'image, a number' => ['image' => 5],
    'image, null in a list' => ['image' => ['https://example.com/a.jpg', null]],
    'image, in a list' => ['image' => [['src' => 'https://example.com/a.jpg']]],
    'salePrice' => ['salePrice' => '1500'],
    'salePrice, higher' => ['salePrice' => 2000],
    'salePriceEnd' => ['salePrice' => 9, 'salePriceEnd' => '2026-11-30'],
    'salePriceEnd, hour 24' => ['salePrice' => 9, 'salePriceEnd' => '2026-11-30T24:00Z'],
    'salePriceEnd, second 60' => ['salePrice' => 9, 'salePriceEnd' => '2026-11-30T23:59:60Z'],
    'salePriceEnd, offset of 25 hours' => ['salePrice' => 9, 'salePriceEnd' => '2026-11-30T23:59+25:00'],
    'salePriceEnd, offset of 75 minutes' => ['salePrice' => 9, 'salePriceEnd' => '2026-11-30T23:59+02:75'],
    'salePriceEnd, no offset' => ['salePrice' => 9, 'salePriceEnd' => '2026-11-30T23:59'],
    'salePriceEnd, not later' => ['salePrice' => 9, 'salePriceStart' => '2026-11-30T23:59Z', 'salePriceEnd' => '2026-11-30T23:59Z'],
] as $case => $wrong) {
    $message = '';
    try {
        productSocialTags([...$product, ...$wrong]);
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    productSocialAssertSame("refused: {$case}", true, str_contains($message, '[product.' . explode(',', $case)[0] . ']'));
}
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
