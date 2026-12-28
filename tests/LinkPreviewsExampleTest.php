<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

function linkPreviewsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAILED {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

ob_start();
require __DIR__ . '/../examples/link-previews.php';
$output = (string) ob_get_clean();

// The tags that WhatsApp, LinkedIn, and X name in their documentation.
foreach ([
    '<meta property="og:title" content="Blue Shirt">',
    '<meta property="og:description" content="A cotton shirt in four sizes.">',
    '<meta property="og:url" content="https://example.com/shirts/blue">',
    '<meta property="og:image" content="https://example.com/shirts/blue.jpg">',
    '<meta name="twitter:card" content="summary_large_image">',
    '<meta name="twitter:image" content="https://example.com/shirts/blue.jpg">',
] as $tag) {
    linkPreviewsAssertSame($tag, true, str_contains($output, $tag));
}

// The guide shows the code of the example and its output.
$guide = (string) file_get_contents(__DIR__ . '/../docs/guides/usage/link-previews.md');
$example = (string) file_get_contents(__DIR__ . '/../examples/link-previews.php');
$code = trim((string) substr($example, (int) strpos($example, 'use Maatify')));
linkPreviewsAssertSame('the guide shows the example', true, str_contains($guide, "```php\n{$code}\n```"));
linkPreviewsAssertSame('the guide shows the output', true, str_contains($guide, "```html\n{$output}```"));

// The smaller card and the values only for X.
$html = (new FluentSeoBuilder())
    ->title('Blue Shirt')
    ->openGraphImage('https://example.com/shirts/blue.jpg')
    ->twitterCard('summary')
    ->twitterTitle('Blue Shirt on X')
    ->twitterImage('https://example.com/shirts/blue-x.jpg')
    ->render();
foreach ([
    '<meta name="twitter:card" content="summary">',
    '<meta property="og:title" content="Blue Shirt">',
    '<meta name="twitter:title" content="Blue Shirt on X">',
    '<meta property="og:image" content="https://example.com/shirts/blue.jpg">',
    '<meta name="twitter:image" content="https://example.com/shirts/blue-x.jpg">',
] as $tag) {
    linkPreviewsAssertSame($tag, true, str_contains($html, $tag));
}

// Without these values the builder leaves out the tags, as the guide says.
$html = (new FluentSeoBuilder())->title('Blue Shirt')->render();
foreach (['og:description', 'og:url', 'og:image', 'twitter:image'] as $name) {
    linkPreviewsAssertSame("no {$name}", false, str_contains($html, $name));
}
linkPreviewsAssertSame('the card without an image', true, str_contains($html, '<meta name="twitter:card" content="summary">'));

// The product and article presets take the image from the data.
foreach ([
    EcommerceSeoPresetFactory::productDetail('Blue Shirt', 'A cotton shirt.', ['name' => 'Blue Shirt', 'image' => ['https://example.com/a.jpg', 'https://example.com/b.jpg']], ['canonicalUrl' => 'https://example.com/a']),
    SeoPagePresetFactory::article('News', 'A story.', ['headline' => 'News', 'author' => 'Sara', 'publisher' => 'Example', 'datePublished' => '2026-12-28T08:00:00+00:00', 'image' => ['https://example.com/a.jpg', 'https://example.com/b.jpg']], ['canonicalUrl' => 'https://example.com/a']),
] as $page) {
    linkPreviewsAssertSame('the first image of the data', true, str_contains($page->html, '<meta name="twitter:image" content="https://example.com/a.jpg">'));
}

echo "Link previews example tests passed\n";
