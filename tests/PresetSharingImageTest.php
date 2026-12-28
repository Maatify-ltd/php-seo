<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Metadata\Mapper\OpenGraphHtmlRenderer;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
use Maatify\Seo\Validation\Service\OpenGraphProtocolValidator;

/*
 * A product or an article shares its own image, and a page without an image does not ask for a large image card.
 */

/** @param array{?string, string} $expected the image and the card */
function presetSharingImageAssert(string $label, array $expected, SeoPagePresetOutputDTO $page): void
{
    // The first tag of each name: a product also writes its other images.
    $tags = array_column(array_reverse($page->socialTags), 'content', 'name');
    $actual = [
        'social tags' => [$tags['og:image'] ?? null, $tags['twitter:card'] ?? null],
        'twitter image' => [$tags['twitter:image'] ?? null, $tags['twitter:card'] ?? null],
        'meta tags' => [$page->metaTags->openGraphImage, $page->metaTags->twitterCard],
        'meta tags, twitter image' => [$page->metaTags->twitterImage, $page->metaTags->twitterCard],
    ];
    foreach ($actual as $source => $values) {
        if ($values !== $expected) {
            fwrite(STDERR, "Assertion failed: {$label}, {$source}\nExpected: " . json_encode($expected) . "\nActual: " . json_encode($values) . "\n");
            exit(1);
        }
    }
    if ($expected[0] !== null && !str_contains($page->html, '<meta property="og:image" content="' . $expected[0] . '">')) {
        fwrite(STDERR, "Assertion failed: {$label}, html\n{$page->html}\n");
        exit(1);
    }
}

$a = 'https://example.com/a.jpg';
$b = 'https://example.com/b.jpg';
$article = ['author' => 'Sara', 'datePublished' => '2026-01-01'];

presetSharingImageAssert('product image', [$a, 'summary_large_image'], SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => $a]));
presetSharingImageAssert('first of the product images', [$b, 'summary_large_image'], EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', 'image' => [$b, $a]]));
presetSharingImageAssert('article image', [$a, 'summary_large_image'], ContentSeoPresetFactory::blogPost('News', null, $article + ['image' => $a]));
presetSharingImageAssert('the option wins', [$b, 'summary_large_image'], SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => $a], ['imageUrl' => $b]));
presetSharingImageAssert('the card option wins', [$a, 'summary'], SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => $a], ['twitterCard' => 'summary']));
presetSharingImageAssert('product without an image', [null, 'summary'], SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug']));
presetSharingImageAssert('page without an image', [null, 'summary'], SeoPagePresetFactory::generic('Page'));
presetSharingImageAssert('home with an image', [$a, 'summary_large_image'], SeoPagePresetFactory::home('Page', null, ['imageUrl' => $a]));

$withAlt = SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => $a], ['imageAlt' => 'A "red" mug']);
$withoutImage = SeoPagePresetFactory::generic('Page', null, ['imageAlt' => 'A red mug']);
$tags = array_column($withAlt->socialTags, 'content', 'name');
foreach ([
    'alt of both images' => [['A "red" mug', 'A "red" mug'], [$tags['og:image:alt'] ?? null, $tags['twitter:image:alt'] ?? null]],
    'alt in the meta tags' => [['A "red" mug', 'A "red" mug'], [$withAlt->metaTags->openGraphImageAlt, $withAlt->metaTags->twitterImageAlt]],
    'alt in the html, once each' => [2, substr_count($withAlt->html, 'content="A &quot;red&quot; mug"')],
    'an alt gives no info about a missing one' => [[], array_filter((new OpenGraphProtocolValidator())->validate($withAlt)->diagnostics, static fn(SeoCompanionDiagnosticDTO $diagnostic): bool => $diagnostic->code === 'missing_og_image_alt')],
    'an alt without an image' => [[SeoPagePresetFactory::generic('Page')->html, null], [$withoutImage->html, $withoutImage->metaTags->openGraphImageAlt]],
    'an alt with a blank image' => [SeoPagePresetFactory::generic('Page')->html, SeoPagePresetFactory::generic('Page', null, ['imageUrl' => ' ', 'imageAlt' => 'A red mug'])->html],
    'a blank alt' => [SeoPagePresetFactory::generic('Page', null, ['imageUrl' => $a])->html, SeoPagePresetFactory::generic('Page', null, ['imageUrl' => $a, 'imageAlt' => ' '])->html],
] as $label => [$expected, $actual]) {
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . json_encode($expected) . "\nActual: " . json_encode($actual) . "\n");
        exit(1);
    }
}

$images = static fn(SeoPagePresetOutputDTO $page): array => array_values(array_map(static fn(array $tag): string => $tag['content'], array_filter($page->socialTags, static fn(array $tag): bool => $tag['name'] === 'og:image')));
$sized = SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => [$a, $b, $b, $a]], ['imageAlt' => 'A mug', 'imageWidth' => 1200, 'imageHeight' => 630, 'locale' => 'ar_EG', 'alternateLocales' => ['en_US', 'ar_EG', 'fr_FR', 'en_US']]);
foreach ([
    'every image of a product, once' => [[$a, $b], $images($sized)],
    'the option image comes first' => [[$b, $a], $images(SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => [$a, $b]], ['imageUrl' => $b]))],
    'an article shares one image' => [[$a], $images(ContentSeoPresetFactory::blogPost('News', null, $article + ['image' => [$a, $b]]))],
    'the size belongs to the first image' => [true, str_contains($sized->html, '<meta property="og:image" content="' . $a . '">' . "\n" . '<meta property="og:image:width" content="1200">' . "\n" . '<meta property="og:image:height" content="630">' . "\n" . '<meta property="og:image:alt" content="A mug">')],
    'the meta tags give the same Open Graph tags' => [implode("\n", array_filter(explode("\n", $sized->socialHtml), static fn(string $tag): bool => !str_contains($tag, 'twitter:'))), (new OpenGraphHtmlRenderer())->render($sized->metaTags)],
    'the size in the meta tags' => [[1200, 630], [$sized->metaTags->openGraphImageWidth, $sized->metaTags->openGraphImageHeight]],
    'a size without an image' => [SeoPagePresetFactory::generic('Page')->html, SeoPagePresetFactory::generic('Page', null, ['imageWidth' => 1200])->html],
    'the other locales' => [['en_US', 'fr_FR'], array_column(array_filter($sized->socialTags, static fn(array $tag): bool => $tag['name'] === 'og:locale:alternate'), 'content')],
] as $label => [$expected, $actual]) {
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . json_encode($expected) . "\nActual: " . json_encode($actual) . "\n");
        exit(1);
    }
}

$described = SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => [['url' => $a, 'alt' => 'Front'], ['url' => $b, 'alt' => 'Back']]]);
$otherFirst = SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => [['url' => $a, 'alt' => 'Front'], ['url' => $b, 'alt' => null]]], ['imageUrl' => $b, 'imageAlt' => 'Shared']);
$one = SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => ['url' => $a, 'alt' => 'Front']]);
$imageTags = static fn(SeoPagePresetOutputDTO $page): array => array_column(array_filter($page->socialTags, static fn(array $tag): bool => str_starts_with($tag['name'], 'og:image')), 'content');
foreach ([
    'each image has its text' => [[$a, 'Front', $b, 'Back'], $imageTags($described)],
    'the text of the sharing image, in the meta tags' => [['Front', 'Front'], [$described->metaTags->openGraphImageAlt, $described->metaTags->twitterImageAlt]],
    'the option describes the sharing image' => [[$b, 'Shared', $a, 'Front'], $imageTags($otherFirst)],
    'the JSON-LD has only the URLs' => [[$a, $b], $described->schemas[0]->jsonSerialize()['image'] ?? null],
    'the first text of a repeated image' => [[$a, 'Front', $b, 'Back'], $imageTags(SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => [['url' => $a, 'alt' => 'Front'], ['url' => $b, 'alt' => ''], ['url' => $b, 'alt' => 'Back'], ['url' => $b, 'alt' => 'Other']]]))],
    'one image' => [[[$a, 'Front'], $a], [$imageTags($one), $one->schemas[0]->jsonSerialize()['image'] ?? null]],
    'the text of the product image that is shared' => [[$b, 'Back', $a], $imageTags(SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'image' => [$a, ['url' => $b, 'alt' => 'Back']]], ['imageUrl' => $b]))],
] as $label => [$expected, $actual]) {
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . json_encode($expected) . "\nActual: " . json_encode($actual) . "\n");
        exit(1);
    }
}

foreach ([['imageWidth' => 0], ['imageHeight' => -1], ['imageWidth' => '1200'], ['alternateLocales' => 'en_US']] as $options) {
    try {
        SeoPagePresetFactory::generic('Page', null, $options + ['imageUrl' => $a]);
    } catch (SeoInvalidArgumentException $exception) {
        if (str_contains($exception->getMessage(), (string) array_key_first($options))) {
            continue;
        }
    }
    fwrite(STDERR, 'Assertion failed: accepted ' . json_encode($options) . "\n");
    exit(1);
}

echo "Preset sharing image tests passed\n";
