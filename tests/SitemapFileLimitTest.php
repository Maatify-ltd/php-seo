<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;

/*
 * A sitemap file above the limits of the Sitemaps protocol is not written, because search engines reject it.
 */

ini_set('memory_limit', '1G');

function sitemapFileLimitMessage(callable $render): string
{
    try {
        $render();

        return '';
    } catch (SeoInvalidArgumentException $exception) {
        return $exception->getMessage();
    }
}

$url = new SitemapUrlDTO('https://example.com/a');
$entry = new SitemapIndexEntryDTO('https://example.com/a.xml');
$service = new SitemapGeneratorService();
/** @var array<string, array{object, callable(array<mixed>): mixed}> $writers */
$writers = [
    'urls' => [$url, static fn(array $items): string => (new SitemapXmlStringRenderer())->renderUrlSet($items)],
    'generated urls' => [$url, static fn(array $items): string => $service->generateUrlSitemap($items)->xml],
    'sitemaps' => [$entry, static fn(array $items): string => (new SitemapIndexXmlStringRenderer())->renderIndex($items)],
    'generated sitemaps' => [$entry, static fn(array $items): string => $service->generateSitemapIndex($items)->xml],
];
$results = [];
foreach ($writers as $label => [$item, $render]) {
    $results["{$label}: 50000"] = sitemapFileLimitMessage(static fn() => $render(array_fill(0, 50000, $item))) === '';
    $results["{$label}: 50001"] = str_contains(sitemapFileLimitMessage(static fn() => $render(array_fill(0, 50001, $item))), 'at most 50000 entries, 50001 given.');
}

$long = new SitemapUrlDTO('https://example.com/' . str_repeat('a', 2000));
$results['a small count with too many bytes'] = str_contains(sitemapFileLimitMessage(static fn() => (new SitemapXmlStringRenderer())->renderUrlSet(array_fill(0, 26000, $long))), 'at most 52428800 bytes');

if (in_array(false, $results, true)) {
    fwrite(STDERR, 'Assertion failed: ' . implode(', ', array_keys($results, false, true)) . "\n");
    exit(1);
}

echo "Sitemap file limit tests passed\n";
