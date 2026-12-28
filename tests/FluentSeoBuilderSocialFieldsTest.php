<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Preview\Factory\SocialPreviewFactory;

/*
 * The site name, the locale, the accounts, and the image texts reach the page, and each tag appears once.
 */

function fluentSocialFieldsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

$page = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())->title('Shoes')->openGraphImage('https://example.com/og.jpg');

$html = $page()->siteName('A & B')->locale('ar_EG')->openGraphImageAlt('Red "shoes"')->twitterSite('@site')->twitterCreator('@me')->render();
foreach ([
    '<meta property="og:site_name" content="A &amp; B">',
    '<meta property="og:locale" content="ar_EG">',
    '<meta property="og:image:alt" content="Red &quot;shoes&quot;">',
    '<meta name="twitter:site" content="@site">',
    '<meta name="twitter:creator" content="@me">',
    '<meta name="twitter:image:alt" content="Red &quot;shoes&quot;">',
] as $tag) {
    fluentSocialFieldsAssertSame($tag, 1, substr_count($html, $tag));
}

/** @var array<string, array{FluentSeoBuilder, ?string}> $alts the expected twitter:image:alt */
$alts = [
    'no text' => [$page(), null],
    'the text of the Open Graph image' => [$page()->openGraphImageAlt('OG'), 'OG'],
    'the same image in both' => [$page()->openGraphImageAlt('OG')->twitterImage('https://example.com/og.jpg'), 'OG'],
    'another Twitter image does not take the text' => [$page()->openGraphImageAlt('OG')->twitterImage('https://example.com/x.jpg'), null],
    'its own text wins' => [$page()->openGraphImageAlt('OG')->twitterImageAlt('X'), 'X'],
    'an empty text leaves out the tag' => [$page()->openGraphImageAlt('OG')->twitterImageAlt(''), ''],
    'without defaults' => [$page()->openGraphImageAlt('OG')->withoutSocialDefaults(), null],
];
foreach ($alts as $label => [$builder, $expected]) {
    fluentSocialFieldsAssertSame($label, $expected, $builder->buildMetaTags()->twitterImageAlt);
}

// A text without an image is left out.
$noImage = (new FluentSeoBuilder())->title('Title')->openGraphImageAlt('OG')->twitterImageAlt('X');
fluentSocialFieldsAssertSame('no image', [null, null], [$noImage->buildMetaTags()->openGraphImageAlt, $noImage->buildMetaTags()->twitterImageAlt]);
$noImage->twitterImage('https://example.com/x.jpg');
fluentSocialFieldsAssertSame('only a Twitter image', [null, 'X'], [$noImage->buildMetaTags()->openGraphImageAlt, $noImage->buildMetaTags()->twitterImageAlt]);

$preset = SeoPagePresetFactory::article('Title', 'Text', ['author' => 'Sara', 'datePublished' => '2026-01-01'], [
    'canonicalUrl' => 'https://example.com/a',
    'siteName' => 'Site',
    'locale' => 'ar_EG',
    'twitterSite' => '@site',
    'twitterCreator' => '@me',
]);
fluentSocialFieldsAssertSame(
    'the values of a preset',
    ['Site', 'ar_EG', '@site', '@me'],
    [$preset->metaTags->openGraphSiteName, $preset->metaTags->openGraphLocale, $preset->metaTags->twitterSite, $preset->metaTags->twitterCreator],
);
fluentSocialFieldsAssertSame('the preview shows the site name', ['Site', 'Other'], [SocialPreviewFactory::fromPreset($preset)->siteName, SocialPreviewFactory::fromPreset($preset, 'Other')->siteName]);
foreach (['og:site_name', 'og:locale', 'twitter:site"', 'twitter:creator'] as $name) {
    fluentSocialFieldsAssertSame("{$name} appears once in a preset", 1, substr_count($preset->html, $name));
}

echo "Fluent SEO builder social field tests passed\n";
