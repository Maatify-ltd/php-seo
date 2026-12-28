<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;

function pinterestAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAILED {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

function pinterestRefuses(string $label, string $text, callable $call): void
{
    $message = 'no exception';
    try {
        $call();
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    pinterestAssertSame("{$label}: {$message}", true, str_contains($message, $text));
}

/**
 * The tags of a product page, without those of every page.
 *
 * @param array<string, mixed> $product
 * @return list<string> such as `og:rating=4.5`
 */
function pinterestTags(array $product): array
{
    $html = SeoPagePresetFactory::product('Shirt', null, ['name' => 'Shirt', ...$product])->html;
    preg_match_all('/<meta property="((?:og|product):[^"]+)" content="([^"]*)">/', $html, $matches);
    $tags = array_map(static fn(string $name, string $content): string => "{$name}={$content}", $matches[1], $matches[2]);

    return array_values(array_diff($tags, ['og:title=Shirt', 'og:type=product']));
}

// The builder.
pinterestAssertSame('every tag of the builder', implode("\n", [
    '<meta property="product:gtin" content="012345678905">',
    '<meta property="og:upc" content="012345678905">',
    '<meta property="og:rating" content="4.5">',
    '<meta property="og:rating_scale" content="5">',
    '<meta property="og:rating_count" content="113">',
    '<meta property="product:color" content="Sky">',
    '<meta property="product:color:map" content="blue">',
    '<meta property="product:color:image" content="https://example.com/sky.jpg">',
    '<meta property="product:color" content="Hazel">',
    '<meta property="product:color:map" content="brown">',
    '<meta property="product:expiration_time" content="2027-01-31">',
    '<meta property="og:availability:destinations" content="EG">',
    '<meta property="og:availability:destinations" content="SA">',
    '<meta property="og:see_also" content="https://example.com/a">',
    '<meta property="og:referenced" content="https://example.org/b">',
]), (new OpenGraphBuilder())
    ->setProductGtin('012345678905')
    ->setProductRating(4.5, 113)
    ->addProductColor('Sky', 'blue', 'https://example.com/sky.jpg')
    ->addProductColor('Hazel', 'brown')
    ->setProductExpirationTime('2027-01-31')
    ->setProductShippingCountries(['EG', 'SA'])
    ->setProductRelatedUrls(['https://example.com/a'])
    ->setProductReferencedUrls(['https://example.org/b'])
    ->toHtml());
pinterestAssertSame('every country', '<meta property="og:availability:destinations" content="All">', (new OpenGraphBuilder())->setProductShippingCountries(['All'])->toHtml());

// One product code.
foreach (['4006381333931' => 'og:ean', '96385074' => 'og:ean', '012345678905' => 'og:upc', '10012345678902' => null] as $gtin => $tag) {
    pinterestAssertSame("GTIN {$gtin}", $tag === null ? ["product:gtin={$gtin}"] : ["product:gtin={$gtin}", "{$tag}={$gtin}"], pinterestTags(['gtin' => (string) $gtin]));
}
pinterestAssertSame('an ISBN before a GTIN', ['product:gtin=4006381333931', 'product:isbn=9783161484100', 'og:isbn=9783161484100'], pinterestTags(['gtin' => '4006381333931', 'isbn' => '978-3-16-148410-0']));

// Numbers of 9 to 11 digits have a correct last digit here, but no GTIN has that length.
foreach (['123', '123456784', '1234567895', '12345678905', '4006381333930', '012345678906', '96385075', '400638133393', "4006381333931\n", ''] as $gtin) {
    if ($gtin !== '') {
        pinterestAssertSame('no tag for a wrong GTIN ' . $gtin, [], pinterestTags(['gtin' => $gtin]));
    }
    pinterestRefuses('a wrong GTIN ' . $gtin, 'product GTIN', static fn() => (new OpenGraphBuilder())->setProductGtin($gtin));
}
foreach (['9783161484101', '978-3-16-148410-0', '4006381333931', '316148410X', ''] as $isbn) {
    pinterestRefuses('a wrong ISBN ' . $isbn, 'product ISBN', static fn() => (new OpenGraphBuilder())->setProductIsbn($isbn));
}
pinterestAssertSame('no tag for a wrong ISBN', [], pinterestTags(['isbn' => '978-3-16-148410-1']));

// The rating of a preset.
foreach ([
    [['ratingValue' => 4.5, 'reviewCount' => 12], ['og:rating=4.5', 'og:rating_scale=5', 'og:rating_count=12']],
    [['ratingValue' => '87', 'reviewCount' => 3, 'ratingCount' => '20', 'bestRating' => 100, 'worstRating' => 0], ['og:rating=87', 'og:rating_scale=100', 'og:rating_count=20']],
    [['ratingValue' => 4, 'ratingCount' => 0], []],
    [['ratingValue' => 4, 'ratingCount' => 2, 'bestRating' => 4.5], []],
    [['ratingValue' => 4.33, 'ratingCount' => 2, 'bestRating' => 5.0], ['og:rating=4.33', 'og:rating_scale=5', 'og:rating_count=2']],
    [['ratingValue' => '4.0', 'ratingCount' => '012', 'bestRating' => '5.0'], ['og:rating=4', 'og:rating_scale=5', 'og:rating_count=12']],
    [['ratingValue' => 1234.5, 'ratingCount' => 2, 'bestRating' => 2000], ['og:rating=1234.5', 'og:rating_scale=2000', 'og:rating_count=2']],
    [['ratingValue' => 0, 'ratingCount' => 2, 'bestRating' => 0, 'worstRating' => 0], []],
    [['ratingValue' => 4, 'ratingCount' => 2, 'bestRating' => true], []],
    [['ratingValue' => 4, 'ratingCount' => str_repeat('9', 30)], []],
] as [$rating, $expected]) {
    pinterestAssertSame('rating ' . json_encode($rating), $expected, pinterestTags(['aggregateRating' => $rating]));
}

// The price during a sale.
$sale = ['price' => '15.00', 'currency' => 'USD', 'salePrice' => '10.00'];
$prices = static fn(array $tags): array => array_values(array_filter($tags, static fn(mixed $tag): bool => is_string($tag) && str_contains($tag, 'amount')));
pinterestAssertSame('the price for Facebook', ['og:price:amount=15.00', 'product:price:amount=15.00', 'product:sale_price:amount=10.00', 'og:price:standard_amount=15.00'], $prices(pinterestTags($sale)));
$reduced = ['og:price:amount=10.00', 'product:price:amount=10.00', 'product:sale_price:amount=10.00', 'og:price:standard_amount=15.00'];
pinterestAssertSame('the price for Pinterest', $reduced, $prices(pinterestTags([...$sale, 'pinterest' => ['useSalePrice' => true]])));
pinterestAssertSame('false keeps the price for Facebook', pinterestTags($sale), pinterestTags([...$sale, 'pinterest' => ['useSalePrice' => false]]));
pinterestAssertSame('no sale', pinterestTags(['price' => '15.00', 'currency' => 'USD']), pinterestTags(['price' => '15.00', 'currency' => 'USD', 'pinterest' => ['useSalePrice' => true]]));

pinterestAssertSame('the currency of the reduced price', '<meta property="product:price:currency" content="EUR">', (static function (): string {
    $html = (new OpenGraphBuilder())->setProductPrice('15', 'USD')->setProductSalePrice('10', 'EUR')->useSalePriceForPinterest()->toHtml();
    preg_match('/<meta property="product:price:currency"[^>]*>/', $html, $match);

    return $match[0] ?? '';
})());

// The other data of a preset.
pinterestAssertSame('the pinterest key', [
    'product:color=Sky',
    'product:color:map=blue',
    'product:color:image=https://example.com/sky.jpg',
    'product:expiration_time=2027-01-31',
    'og:availability:destinations=EG',
    'og:see_also=https://example.com/a',
    'og:referenced=https://example.org/b',
], pinterestTags(['pinterest' => [
    'colors' => [['name' => 'Sky', 'map' => 'blue', 'image' => 'https://example.com/sky.jpg']],
    'expirationTime' => '2027-01-31',
    'shippingCountries' => ['EG'],
    'relatedUrls' => ['https://example.com/a'],
    'referencedUrls' => ['https://example.org/b'],
]]));
foreach ([null, [], ['colors' => null, 'useSalePrice' => null]] as $none) {
    pinterestAssertSame('no pinterest data', [], pinterestTags(['pinterest' => $none]));
}

// Wrong values.
$urls = array_fill(0, 7, 'https://example.com/a');
foreach ([
    'pinterest' => ['color' => 'blue'],
    'pinterest.colors' => ['colors' => 'blue'],
    'pinterest.colors.0' => ['colors' => ['blue']],
    'pinterest.colors.0.map' => ['colors' => [['name' => 'Sky']]],
    'pinterest.colors.0] is invalid: Unknown key [img]' => ['colors' => [['name' => 'Sky', 'map' => 'blue', 'img' => 'x']]],
    'color map' => ['colors' => [['name' => 'Sky', 'map' => 'sky']]],
    'pinterest.colors.0.image' => ['colors' => [['name' => 'Sky', 'map' => 'blue', 'image' => '/a.jpg']]],
    'pinterest.expirationTime' => ['expirationTime' => 'soon'],
    'shipping countries' => ['shippingCountries' => ['eg']],
    'pinterest.shippingCountries' => ['shippingCountries' => 'EG'],
    'related URLs' => ['relatedUrls' => $urls],
    'referenced URLs' => ['referencedUrls' => ['/a']],
    'pinterest.useSalePrice' => ['useSalePrice' => 1],
] as $field => $data) {
    pinterestRefuses($field, $field, static fn() => pinterestTags(['pinterest' => $data]));
}
pinterestRefuses('All with a country', 'pass only All', static fn() => (new OpenGraphBuilder())->setProductShippingCountries(['All', 'EG']));
pinterestRefuses('a blank color', 'product color', static fn() => (new OpenGraphBuilder())->addProductColor(' ', 'blue'));
foreach (['', '/a.jpg'] as $image) {
    pinterestRefuses("color image [{$image}]", 'product color image', static fn() => (new OpenGraphBuilder())->addProductColor('Sky', 'blue', $image));
}
foreach (['', 'soon', '2027-02-30'] as $time) {
    pinterestRefuses("expiration time [{$time}]", 'product expiration time', static fn() => (new OpenGraphBuilder())->setProductExpirationTime($time));
}
foreach ([[6, 1, 5], [-1, 1, 5], [NAN, 1, 5], [4, 0, 5], [0, 1, 0]] as [$value, $count, $scale]) {
    pinterestRefuses("rating {$count} {$scale}", 'product rating', static fn() => (new OpenGraphBuilder())->setProductRating($value, $count, $scale));
}

// The colors in the documentation of Pinterest, on December 28, 2026.
pinterestAssertSame('the colors', [
    'beige', 'black', 'blue', 'bronze', 'brown', 'gold', 'green', 'gray', 'metallic', 'multicolored', 'off-white', 'orange',
    'pink', 'purple', 'red', 'silver', 'transparent', 'turquoise', 'white', 'yellow',
], OpenGraphBuilder::PRODUCT_COLORS);

// The Facebook guide shows the exact output of its product example.
$facebook = (string) file_get_contents(__DIR__ . '/../docs/guides/usage/facebook.md');
pinterestAssertSame('the Facebook guide has the example', 1, preg_match('/```php\n((?:(?!```).)*retailerItemId(?:(?!```).)*)```\n\n```html\n(.*?)\n```/s', $facebook, $blocks));
ob_start();
eval($blocks[1] ?? '');
pinterestAssertSame('the output in the Facebook guide', $blocks[2] ?? null, trim((string) ob_get_clean()));

// The keys of the guide.
$guide = (string) file_get_contents(__DIR__ . '/../docs/guides/usage/pinterest.md');
foreach (['colors', 'shippingCountries', 'relatedUrls', 'referencedUrls', 'expirationTime', 'useSalePrice'] as $key) {
    pinterestAssertSame("the guide explains {$key}", true, str_contains($guide, "| `{$key}` |") && str_contains($guide, "'{$key}' =>"));
}

echo "Pinterest product tags tests passed\n";
