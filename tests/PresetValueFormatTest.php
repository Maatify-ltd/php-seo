<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

/*
 * The page presets reject a price, currency, date, image URL, or page URL that Google cannot read.
 */

/** @param array<string, mixed> $data */
function presetValueFormatBuild(string $preset, array $data): void
{
    match ($preset) {
        'product' => SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug'] + $data),
        'offer' => EcommerceSeoPresetFactory::offerLanding('Mug', null, $data),
        'article' => ContentSeoPresetFactory::blogPost('News', null, $data + ['author' => 'Sara', 'datePublished' => '2026-01-01']),
        'business' => LocalBusinessSeoPresetFactory::locationPage('Shop', null, ['name' => 'Shop', 'telephone' => '1'] + $data),
        'items[0]' => SeoPagePresetFactory::category('Mugs', null, [isset($data['item']) && is_string($data['item']) ? $data['item'] : $data]),
        default => SeoPagePresetFactory::generic('Page', null, $data),
    };
}

/** @var list<array{string, string, list<mixed>, list<mixed>}> $cases */
$cases = [
    ['product.price', 'price', ['19,99 $', '-5', -5, 'free'], ['19.99', 19.99, 0, '0']],
    ['product.currency', 'currency', ['dollar', 'usd', '$'], ['USD', 'EGP']],
    ['product.image', 'image', ['/a.jpg', 'a.jpg', ['https://example.com/a.jpg', '/b.jpg']], ['https://example.com/a.jpg', ['https://example.com/صورة.jpg']]],
    ['offer.price', 'price', ['5 USD'], ['5']],
    ['offer.currency', 'currency', ['dollar'], ['USD']],
    ['article.datePublished', 'datePublished', ['01/02/2026', 'yesterday', '2026-02-30', '2026-01-31 09:00:00'], ['2026-01-31', '2026-01-31T09:00:00+02:00', (new DateTimeImmutable())->format(DATE_ATOM)]],
    ['article.dateModified', 'dateModified', ['01/02/2026'], ['2026-01-31']],
    ['article.image', 'image', ['/a.jpg'], ['https://example.com/a.jpg']],
    ['business.logo', 'logo', ['/a.png'], ['https://example.com/a.png']],
    ['items[0]', 'item', ['/mug', 'mug', 'javascript:alert(1)'], ['https://example.com/mug', 'https://example.com/كوب']],
    ['items[0].url', 'url', ['/mug', 'https://example.com/a mug'], ['https://example.com/mug']],
    ['breadcrumbs[0].url', 'breadcrumbs', [[['name' => 'Home', 'url' => '/']], [['name' => 'Home', 'url' => 'example.com']]], [[['name' => 'Home', 'url' => 'https://example.com']], [['name' => 'Home', 'url' => null]]]],
    ['imageUrl', 'imageUrl', ['/a.jpg'], ['https://example.com/a.jpg', ' ']],
];

foreach ($cases as [$field, $key, $invalid, $valid]) {
    $preset = explode('.', $field)[0];
    foreach ($valid as $value) {
        presetValueFormatBuild($preset, [$key => $value]);
    }
    foreach ($invalid as $value) {
        try {
            presetValueFormatBuild($preset, [$key => $value]);
        } catch (SeoInvalidArgumentException $exception) {
            if (str_starts_with($exception->getMessage(), "Field [{$field}] is invalid: [")) {
                continue;
            }
            fwrite(STDERR, "{$field}: {$exception->getMessage()}\n");
            exit(1);
        }

        fwrite(STDERR, "{$field} accepted " . json_encode($value) . "\n");
        exit(1);
    }
}

echo "Preset value format tests passed\n";
