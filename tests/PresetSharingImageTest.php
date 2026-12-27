<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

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
    $tags = array_column($page->socialTags, 'content', 'name');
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

echo "Preset sharing image tests passed\n";
