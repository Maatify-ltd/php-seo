<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Preview\Factory\SerpPreviewFactory;
use Maatify\Seo\Preview\Factory\SocialPreviewFactory;

/*
 * The preview factories accept the option names of the page presets next to their own key names.
 */

function previewInputKeysAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$text = ['title' => 'Mug', 'description' => 'A mug.'];
$own = $text + ['image_url' => 'https://example.com/a.jpg', 'url' => 'https://example.com/a', 'type' => 'product', 'site_name' => 'Shop', 'twitter_card' => 'summary'];
$options = $text + ['imageUrl' => 'https://example.com/a.jpg', 'canonicalUrl' => 'https://example.com/a', 'openGraphType' => 'product', 'siteName' => 'Shop', 'twitterCard' => 'summary'];
$social = SocialPreviewFactory::fromArray($own)->jsonSerialize();
previewInputKeysAssertSame('own keys give no warning', [], $social['warnings']);
previewInputKeysAssertSame('social option names', $social, SocialPreviewFactory::fromArray($options)->jsonSerialize());
previewInputKeysAssertSame('own keys win', $social, SocialPreviewFactory::fromArray($own + ['imageUrl' => 'x', 'canonicalUrl' => 'x', 'openGraphType' => 'x', 'siteName' => 'x', 'twitterCard' => 'x'])->jsonSerialize());
previewInputKeysAssertSame('a value of another type is skipped', $social, SocialPreviewFactory::fromArray(['image_url' => 5] + $options)->jsonSerialize());

previewInputKeysAssertSame('a blank value is skipped', $social, SocialPreviewFactory::fromArray(['image_url' => ' ', 'url' => ''] + $options)->jsonSerialize());

$serialized = $text + ['open_graph_image' => 'https://example.com/a.jpg', 'canonical_url' => 'https://example.com/a', 'open_graph_type' => 'product', 'site_name' => 'Shop', 'twitter_card' => 'summary'];
previewInputKeysAssertSame('keys of serialized metadata', $social, SocialPreviewFactory::fromArray($serialized)->jsonSerialize());

// Serialized metadata gives the same preview as the object.
$page = (new FluentSeoBuilder())->title('Page')->description('Page text')->canonical('https://example.com/a')->siteName('Shop');
$pages = [
    'page values only' => clone $page,
    'Open Graph values' => (clone $page)->openGraphTitle('Shared')->openGraphDescription('Shared text')->openGraphImage('https://example.com/og.jpg')->openGraphUrl('https://example.com/shared'),
    'Twitter image only' => (clone $page)->twitterImage('https://example.com/tw.jpg'),
    'Twitter values only' => (clone $page)->withoutSocialDefaults()->twitterTitle('Tweet')->twitterDescription('Tweet text'),
    'tags left out' => (clone $page)->openGraphTitle('')->openGraphDescription(''),
];
$titles = [];
foreach ($pages as $label => $builder) {
    $metaTags = $builder->buildMetaTags();
    $decoded = json_decode(json_encode($metaTags, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    assert(is_array($decoded));
    /** @var array<string, mixed> $decoded */
    $preview = SocialPreviewFactory::fromMetaTags($metaTags)->jsonSerialize();
    previewInputKeysAssertSame($label, $preview, SocialPreviewFactory::fromArray($decoded)->jsonSerialize());
    $titles[] = [$preview['title'], $preview['image_url']];
}
previewInputKeysAssertSame('titles and images', [['Page', null], ['Shared', 'https://example.com/og.jpg'], ['Page', 'https://example.com/tw.jpg'], ['Tweet', null], ['Page', null]], $titles);

$serp = SerpPreviewFactory::fromArray($text + ['url' => 'https://example.com/a'])->jsonSerialize();
foreach (['canonical_url', 'canonicalUrl'] as $key) {
    previewInputKeysAssertSame('SERP ' . $key, $serp, SerpPreviewFactory::fromArray($text + [$key => 'https://example.com/a'])->jsonSerialize());
}

echo "Preview input key tests passed\n";
