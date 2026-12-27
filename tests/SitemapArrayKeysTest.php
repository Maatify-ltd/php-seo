<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

/*
 * A misspelled key in a sitemap array throws, and an array with every key of the DTOs is accepted.
 */

function sitemapArrayKeysAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

$renderer = new SitemapXmlStringRenderer();
$url = new SitemapUrlDTO(
    'https://example.com/a',
    '2026-01-31',
    'daily',
    0.5,
    [new SitemapAlternateUrlDTO('ar', 'https://example.com/ar')],
    [new SitemapImageDTO('https://example.com/a.jpg', 'Title')],
    [new SitemapVideoDTO('https://example.com/a.jpg', 'Title', 'Text', 'https://example.com/a.mp4', tags: ['a'])],
    [new SitemapNewsDTO('Daily', 'en', '2026-01-31', 'Title')],
);
$array = json_decode(json_encode($url, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
sitemapArrayKeysAssertSame('an array with every key', $renderer->renderUrlEntry($url), $renderer->renderUrlEntry($array));

$loc = ['loc' => 'https://example.com/a'];
$video = ['thumbnailLoc' => 'https://example.com/a.jpg', 'title' => 'Title', 'description' => 'Text', 'contentLoc' => 'https://example.com/a.mp4'];
$news = ['publicationName' => 'Daily', 'publicationLanguage' => 'en', 'publicationDate' => '2026-01-31', 'title' => 'Title'];
/** @var array<string, callable(): string> $cases */
$cases = [
    'lastMod' => static fn(): string => $renderer->renderUrlSet([$loc + ['lastMod' => '2026-01-31']]),
    'image' => static fn(): string => $renderer->renderUrlEntry($loc + ['image' => []]),
    'href' => static fn(): string => $renderer->renderUrlEntry($loc + ['alternates' => [['hreflang' => 'ar', 'url' => 'https://example.com/ar', 'href' => 'x']]]),
    'alt' => static fn(): string => $renderer->renderUrlEntry($loc + ['images' => [$loc + ['alt' => 'x']]]),
    'thumbnail' => static fn(): string => $renderer->renderUrlEntry($loc + ['videos' => [$video + ['thumbnail' => 'x']]]),
    'name' => static fn(): string => $renderer->renderUrlEntry($loc + ['news' => [$news + ['name' => 'x']]]),
    'changefreq' => static fn(): string => (new SitemapIndexXmlStringRenderer())->renderEntry($loc + ['changefreq' => 'daily']),
];
foreach ($cases as $key => $render) {
    try {
        $render();
        $message = '';
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    sitemapArrayKeysAssertSame($key, true, str_starts_with($message, "Field [{$key}] is invalid: There is no such key. The keys are "));
}

echo "Sitemap array key tests passed\n";
