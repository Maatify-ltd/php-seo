<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;

/*
 * An invalid value in a long list is reported with the position of its entry and the name of its field.
 */

$good = ['loc' => 'https://example.com/a'];
$urls = static fn(mixed $bad): string => (new SitemapXmlStringRenderer())->renderUrlSet([$good, $good, $bad]);
$index = static fn(mixed $bad): string => (new SitemapIndexXmlStringRenderer())->renderIndex([$good, $bad]);
$needsUrl = 'an absolute HTTP or HTTPS URL is needed, such as https://example.com/page.';
/** @var array<string, array{callable(): mixed, string, int}> $cases */
$cases = [
    'a relative URL' => [static fn() => $urls(['loc' => '/a']), "Entry [urls[2]]: Field [loc]: URL [/a] is invalid: {$needsUrl}", SeoErrorCode::INVALID_URL],
    'no URL' => [static fn() => $urls([]), 'Entry [urls[2]]: Field [loc] must not be empty.', SeoErrorCode::INVALID_EMPTY_FIELD],
    'a wrong date' => [static fn() => $urls($good + ['lastmod' => 'today']), 'Entry [urls[2]]: Field [lastmod] is invalid: must be YYYY-MM-DD or a full date and time with a time zone.', SeoErrorCode::INVALID_VALUE],
    'an entry of another type' => [static fn() => $urls('https://example.com/a'), 'Entry [urls[2]]: Field [url] is invalid: must be an array or a SitemapUrlDTO.', SeoErrorCode::INVALID_VALUE],
    'an image' => [static fn() => $urls($good + ['images' => [$good, ['loc' => 'a.jpg']]]), "Entry [urls[2].images[1]]: Field [loc]: URL [a.jpg] is invalid: {$needsUrl}", SeoErrorCode::INVALID_URL],
    'an alternate' => [static fn() => $urls($good + ['alternates' => [['hreflang' => 'ar', 'url' => '/ar']]]), "Entry [urls[2].alternates[0]]: Field [url]: URL [/ar] is invalid: {$needsUrl}", SeoErrorCode::INVALID_URL],
    'a video' => [static fn() => $urls($good + ['videos' => [['title' => 'Title']]]), 'Entry [urls[2].videos[0]]: Field [thumbnailLoc] must not be empty.', SeoErrorCode::INVALID_EMPTY_FIELD],
    'news' => [static fn() => $urls($good + ['news' => [['title' => 'Title']]]), 'Entry [urls[2].news[0]]: Field [publicationName] must not be empty.', SeoErrorCode::INVALID_EMPTY_FIELD],
    'a named entry' => [static fn() => (new SitemapXmlStringRenderer())->renderUrlSet(['home' => ['loc' => '/a']]), "Entry [urls[home]]: Field [loc]: URL [/a] is invalid: {$needsUrl}", SeoErrorCode::INVALID_URL],
    'an index entry' => [static fn() => $index(['loc' => '/a.xml']), "Entry [sitemaps[1]]: Field [loc]: URL [/a.xml] is invalid: {$needsUrl}", SeoErrorCode::INVALID_URL],
    'a fragment' => [static fn() => $urls(['loc' => 'https://example.com/a#b']), 'Entry [urls[2]]: Field [loc]: URL [https://example.com/a#b] is invalid: a sitemap lists whole pages, so leave out the part from # on.', SeoErrorCode::INVALID_URL],
    'a DTO' => [static fn() => new SitemapUrlDTO('/a'), "Field [loc]: URL [/a] is invalid: {$needsUrl}", SeoErrorCode::INVALID_URL],
    'the generator' => [static fn() => (new SitemapGeneratorService())->generateUrlSitemap([new SitemapUrlDTO('https://example.com/a'), $good]), 'Field [urls[1]] is invalid: must be a SitemapUrlDTO.', SeoErrorCode::INVALID_VALUE],
];
foreach ($cases as $label => [$call, $message, $code]) {
    try {
        $call();
        $actual = ['nothing thrown', 0];
    } catch (SeoInvalidArgumentException $exception) {
        $actual = [$exception->getMessage(), $exception->getCode()];
    }
    if ($actual !== [$message, $code]) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: {$message} ({$code})\nActual: {$actual[0]} ({$actual[1]})\n");
        exit(1);
    }
}

// A DTO keeps text that XML cannot hold until the file is written.
try {
    $urls(new SitemapUrlDTO('https://example.com/a', images: [new SitemapImageDTO('https://example.com/a.jpg', substr('صورة', 0, 3))]));
    $message = '';
} catch (SeoInvalidArgumentException $exception) {
    $message = $exception->getMessage();
}
if (!str_starts_with($message, 'Entry [urls[2].images[0]]: Field [image:title] is invalid: ')) {
    fwrite(STDERR, "Assertion failed: text that is not UTF-8: {$message}\n");
    exit(1);
}

echo "Sitemap error location tests passed\n";
