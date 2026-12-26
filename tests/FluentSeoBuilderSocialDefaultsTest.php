<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;

/** @return array<string, ?string> the social values in a fixed order */
function fluentSocialValues(FluentSeoBuilder $builder): array
{
    $meta = $builder->buildMetaTags();

    return [
        'og:title' => $meta->openGraphTitle,
        'og:description' => $meta->openGraphDescription,
        'og:url' => $meta->openGraphUrl,
        'og:type' => $meta->openGraphType,
        'og:image' => $meta->openGraphImage,
        'twitter:card' => $meta->twitterCard,
        'twitter:title' => $meta->twitterTitle,
        'twitter:description' => $meta->twitterDescription,
        'twitter:image' => $meta->twitterImage,
    ];
}

function fluentSocialAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$page = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())->title('Mug')->description('A mug')->canonical('https://example.com/mug');
$defaults = [
    'og:title' => 'Mug',
    'og:description' => 'A mug',
    'og:url' => 'https://example.com/mug',
    'og:type' => 'website',
    'og:image' => null,
    'twitter:card' => 'summary',
    'twitter:title' => 'Mug',
    'twitter:description' => 'A mug',
    'twitter:image' => null,
];

// 1. The page fills every value that is not set, whatever the order of the calls.
fluentSocialAssertSame('defaults', $defaults, fluentSocialValues($page()));
fluentSocialAssertSame('order of the calls', $defaults, fluentSocialValues((new FluentSeoBuilder())->openGraphTitle(null)->canonical('https://example.com/mug')->description('A mug')->title('Mug')));
fluentSocialAssertSame('title only', array_replace($defaults, ['og:description' => null, 'og:url' => null, 'twitter:description' => null]), fluentSocialValues((new FluentSeoBuilder())->title('Mug')));

// 2. One image serves both, and selects the large card.
$image = 'https://example.com/mug.jpg';
fluentSocialAssertSame(
    'one image',
    array_replace($defaults, ['og:image' => $image, 'twitter:card' => 'summary_large_image', 'twitter:image' => $image]),
    fluentSocialValues($page()->openGraphImage($image)),
);
fluentSocialAssertSame(
    'a Twitter image does not become an Open Graph image',
    array_replace($defaults, ['twitter:card' => 'summary_large_image', 'twitter:image' => $image]),
    fluentSocialValues($page()->twitterImage($image)),
);

fluentSocialAssertSame(
    'an empty Twitter image leaves out the tag and gives the small card',
    array_replace($defaults, ['og:image' => $image, 'twitter:image' => '']),
    fluentSocialValues($page()->openGraphImage($image)->twitterImage('')),
);
fluentSocialAssertSame('an empty Open Graph image', 'summary', $page()->openGraphImage('')->buildMetaTags()->twitterCard);

// 3. A value that is set wins, and Twitter follows a custom Open Graph text.
fluentSocialAssertSame(
    'custom Open Graph text',
    array_replace($defaults, ['og:title' => 'OG', 'og:description' => 'OG text', 'og:type' => 'article', 'twitter:title' => 'OG', 'twitter:description' => 'OG text']),
    fluentSocialValues($page()->openGraphTitle('OG')->openGraphDescription('OG text')->openGraphType('article')),
);
fluentSocialAssertSame(
    'custom Twitter values',
    array_replace($defaults, ['twitter:card' => 'player', 'twitter:title' => 'TW', 'twitter:description' => 'TW text']),
    fluentSocialValues($page()->twitterCard('player')->twitterTitle('TW')->twitterDescription('TW text')),
);

fluentSocialAssertSame('custom Open Graph URL', array_replace($defaults, ['og:url' => 'https://example.com/share']), fluentSocialValues($page()->openGraphUrl('https://example.com/share')));

// 4. null gives the default again, and an empty string leaves out that tag only.
fluentSocialAssertSame('null', $defaults, fluentSocialValues($page()->openGraphTitle('OG')->openGraphTitle(null)->twitterCard(null)));
$html = $page()->openGraphTitle('')->twitterDescription('')->render();
fluentSocialAssertSame('empty strings', [false, true, true, false], [
    str_contains($html, 'og:title'),
    str_contains($html, '<meta name="twitter:title" content="Mug">'),
    str_contains($html, 'og:description'),
    str_contains($html, 'twitter:description'),
]);

// 5. Without defaults, only the values that are set remain.
fluentSocialAssertSame(
    'withoutSocialDefaults()',
    array_replace(array_fill_keys(array_keys($defaults), null), ['og:title' => 'OG']),
    fluentSocialValues($page()->openGraphTitle('OG')->withoutSocialDefaults()),
);

fluentSocialAssertSame(
    'withoutSocialDefaults() with an image',
    array_replace(array_fill_keys(array_keys($defaults), null), ['og:image' => $image]),
    fluentSocialValues($page()->withoutSocialDefaults()->openGraphImage($image)),
);

echo "Fluent SEO builder social defaults tests passed\n";
