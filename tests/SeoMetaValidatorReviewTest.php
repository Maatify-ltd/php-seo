<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\Builder\TwitterCardBuilder;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Validation\DTO\HreflangValidationClusterDTO;
use Maatify\Seo\Validation\DTO\HreflangValidationLinkDTO;
use Maatify\Seo\Validation\DTO\HreflangValidationPageDTO;
use Maatify\Seo\Validation\Service\GoogleHreflangClusterValidator;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

/** @param array<string, mixed>|object $meta */
function reviewAssert(string $label, string $expected, array|object $meta): void
{
    $issues = [];
    foreach (SeoMetaValidator::validate($meta)->issues as $issue) {
        if (!str_starts_with($issue->code, 'title_') && !str_starts_with($issue->code, 'description_') && $issue->code !== 'missing_description') {
            $issues[] = "{$issue->severity} {$issue->code} {$issue->field}";
        }
    }
    if ($expected !== implode("\n", $issues)) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n{$expected}\nActual:\n" . implode("\n", $issues));
    }
}

/** @param array<string, mixed> $node */
function reviewAssertNode(string $label, string $expected, array $node): void
{
    reviewAssert($label, $expected, ['title' => 'T', 'jsonLd' => ['@context' => 'https://schema.org'] + $node]);
}

// The context of each schema of its own.
$product = ['@type' => 'Product', 'name' => 'x'];
$missing = 'error json_ld_missing_context jsonLd.@context';
$unknown = 'warning json_ld_unknown_context jsonLd.@context';
foreach ([
    'no context' => [$missing, $product],
    'null context' => [$missing, ['@context' => null] + $product],
    'graph without context' => [$missing, ['@graph' => [$product]]],
    'graph whose nodes have contexts' => ['', ['@graph' => [['@context' => 'https://schema.org'] + $product]]],
    'list' => ['error json_ld_missing_context jsonLd.1.@context', [['@context' => 'https://schema.org'] + $product, $product]],
    'misspelled' => [$unknown, ['@context' => 'https://shema.org'] + $product],
    'other host' => [$unknown, ['@context' => 'https://schema.org.example.com'] + $product],
    'http with a slash' => ['', ['@context' => 'http://schema.org/'] + $product],
    'capital letters' => ['', ['@context' => 'https://Schema.org'] + $product],
    'list of contexts' => ['', ['@context' => ['https://example.com/context', 'https://schema.org']] + $product],
    'own definitions' => ['', ['@context' => ['@vocab' => 'https://schema.org/']] + $product],
    'full names' => ['', ['@type' => 'https://schema.org/Thing', 'https://schema.org/name' => 'x']],
    'builder' => ['', (new ProductJsonLdBuilder())->setName('x')],
    'builder without context' => [$missing, (new ProductJsonLdBuilder())->setName('x')->remove('@context')],
] as $label => [$expected, $schema]) {
    reviewAssert("context: {$label}", $expected, ['title' => 'T', 'jsonLd' => $schema]);
}

// Values that Schema.org or JSON allows.
$offer = ['@type' => 'AggregateOffer', 'lowPrice' => '1', 'priceCurrency' => 'USD'];
reviewAssertNode('a count as text', '', [...$product, 'offers' => [...$offer, 'offerCount' => '8']]);
reviewAssertNode('a count that is no integer', 'error json_ld_invalid_property jsonLd.offers.offerCount', [...$product, 'offers' => [...$offer, 'offerCount' => '8.5']]);
reviewAssertNode('integer IDs', '', [...$product, 'sku' => 12345, 'gtin' => 4006381333931, 'mpn' => 7, 'productID' => 1, 'size' => 42, 'inProductGroupWithID' => 9]);
reviewAssertNode('an integer name', 'error json_ld_invalid_property jsonLd.name', ['@type' => 'Product', 'name' => 5]);
$json = static fn(mixed $value): JsonSerializable => new class ($value) implements JsonSerializable {
    public function __construct(private readonly mixed $value) {}
    public function jsonSerialize(): mixed
    {
        return $this->value;
    }
};
reviewAssertNode('an object with its own JSON form', '', ['@type' => 'Product', 'name' => $json('Shoes'), 'offers' => $json($offer)]);
foreach (['duration', 'addressRegion', 'recipeIngredient'] as $property) {
    reviewAssertNode("a node in {$property}", "warning json_ld_missing_type jsonLd.{$property}.@type", ['@type' => 'Thing', $property => ['name' => 'x']]);
}

// Dates.
foreach ([1735689600, 1.5, false] as $date) {
    reviewAssertNode('a date that is no text', 'error json_ld_invalid_property jsonLd.datePublished', ['@type' => 'Article', 'datePublished' => $date]);
    reviewAssertNode('a date of an offer that is no text', 'error json_ld_invalid_property jsonLd.validFrom', ['@type' => 'Offer', 'validFrom' => $date]);
}
reviewAssertNode('a year', '', ['@type' => 'Organization', 'foundingDate' => 1999]);
reviewAssertNode('a year of an offer', '', ['@type' => 'Offer', 'validFrom' => 2026]);

// Social values.
$image = (new SocialImage('https://example.com/i.jpg'))->setAlt('a');
$openGraph = (new OpenGraphBuilder())->setTitle('T')->setDescription('D')->addImage($image);
$twitter = (new TwitterCardBuilder())->setCard('summary')->setTitle('T')->setDescription('D');
reviewAssert('an image from openGraphTags()', '', (new FluentSeoBuilder())->title('T')->description('D')->openGraphTags((new OpenGraphBuilder())->addImage($image)));
reviewAssert('openGraphTags() without an image', 'warning missing_og_image og:image', (new FluentSeoBuilder())->title('T')->description('D')->openGraphTags((new OpenGraphBuilder())->setFacebookAppId('1')));
foreach (['builder' => [$openGraph, $twitter], 'tags' => [$openGraph->toArray(), $twitter->toArray()]] as $form => [$og, $card]) {
    reviewAssert("social {$form}", '', ['title' => 'T', 'openGraph' => $og, 'twitter' => $card]);
    reviewAssert("social {$form} in an object", '', (object) ['title' => 'T', 'og' => $og, 'twitter' => $card]);
}
reviewAssert('a social image', '', ['title' => 'T', 'openGraph' => ['title' => 'T', 'description' => 'D', 'image' => $image]]);
reviewAssert('a list of social images', '', ['title' => 'T', 'openGraph' => ['title' => 'T', 'description' => 'D', 'image' => [$image, $image]]]);
reviewAssert('names of X', '', ['title' => 'T', 'twitter' => ['twitter:card' => 'summary', 'twitter:title' => 'T', 'twitter:description' => 'D']]);
reviewAssert('an incomplete builder', "warning missing_og_description og:description\nwarning missing_og_image og:image", ['title' => 'T', 'openGraph' => (new OpenGraphBuilder())->setTitle('T')]);
reviewAssert('a small image of a builder', "warning og_image_too_small og:image", ['title' => 'T', 'openGraph' => (new OpenGraphBuilder())->setTitle('T')->setDescription('D')->addImage((new SocialImage('https://example.com/i.jpg'))->setWidth(100)->setHeight(100))]);

// The tag of a Google crawler cannot allow what the general tag forbids.
$effect = 'warning googlebot_rule_without_effect crawlerRobots.googlebot';
foreach ([
    ['noindex', 'index', $effect],
    ['none', 'all', "{$effect}\n{$effect}"],
    ['nofollow', 'index, follow', $effect],
    ['index', 'noindex', ''],
    ['noindex', 'noindex', ''],
    ['noindex', 'max-snippet:50', ''],
    [null, 'index', ''],
] as [$general, $crawler, $expected]) {
    reviewAssert("googlebot {$crawler} with {$general}", $expected, ['title' => 'T', 'robots' => $general, 'crawlerRobots' => ['googlebot' => $crawler]]);
}
reviewAssert('another crawler', '', ['title' => 'T', 'robots' => 'noindex', 'crawlerRobots' => ['bingbot' => 'index']]);

// Hreflang clusters with other spellings of the same URL.
$cluster = static function (string $page, string $link): array {
    $links = [new HreflangValidationLinkDTO('en', $link), new HreflangValidationLinkDTO('fr', 'https://example.com/fr')];
    $result = (new GoogleHreflangClusterValidator())->validate(new HreflangValidationClusterDTO([new HreflangValidationPageDTO($page, $links), new HreflangValidationPageDTO('https://example.com/fr', $links)]));

    return array_map(static fn($diagnostic): string => $diagnostic->code, $result->diagnostics);
};
foreach ([['https://example.com', 'https://Example.com/'], ['https://example.com/عربي', 'https://example.com/%D8%B9%D8%B1%D8%A8%D9%8A'], ['https://example.com:443/a', 'https://example.com/a']] as [$page, $link]) {
    if ($cluster($page, $link) !== []) {
        throw new RuntimeException("Assertion failed: {$page} and {$link} are the same URL.");
    }
}
if (!in_array('hreflang_self_reference_missing', $cluster('https://example.com/a', 'https://example.com/a/'), true)) {
    throw new RuntimeException('Assertion failed: a trailing slash makes another URL.');
}

echo "SEO meta validator review tests passed\n";
