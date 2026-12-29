<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

$urlDto = new SitemapUrlDTO('https://example.com/page-1', '2026-11-01', 'daily', 1.0);

$arrayEntry = [
    'loc' => 'https://example.com/page-2',
    'lastmod' => '2026-11-02',
    'changefreq' => 'weekly',
    'priority' => '0.8',
];

$extendedDto = new SitemapUrlDTO(
    loc: 'https://example.com/en/article',
    lastmod: '2026-07-01T10:00:00+00:00',
    changefreq: 'weekly',
    priority: 0.7,
    alternates: [
        new SitemapAlternateUrlDTO('en', 'https://example.com/en/article'),
        new SitemapAlternateUrlDTO('x-default', 'https://example.com/article'),
    ],
    images: [
        new SitemapImageDTO(
            loc: 'https://cdn.example.com/article.jpg',
        ),
    ],
    videos: [
        new SitemapVideoDTO(
            thumbnailLoc: 'https://cdn.example.com/article-video.jpg',
            title: 'Article video',
            description: 'A representative article video',
            contentLoc: 'https://cdn.example.com/article-video.mp4',
            duration: 120,
            publicationDate: '2026-07-01',
        ),
    ],
    news: [
        new SitemapNewsDTO(
            publicationName: 'Example Daily',
            publicationLanguage: 'en',
            publicationDate: '2026-07-01',
            title: 'Example article',
        ),
    ],
);

$renderer = new SitemapXmlStringRenderer();

echo "--- One URL from a DTO ---\n" . $renderer->renderUrlEntry($urlDto) . "\n\n";
echo "--- One URL from an array ---\n" . $renderer->renderUrlEntry($arrayEntry) . "\n\n";
echo "--- One URL with languages, an image, a video, and news ---\n" . $renderer->renderUrlEntry($extendedDto) . "\n\n";
echo "--- The whole sitemap file ---\n" . $renderer->renderUrlSet([$urlDto, $arrayEntry]) . "\n\n";

$indexRenderer = new SitemapIndexXmlStringRenderer();
$indexEntries = [
    new SitemapIndexEntryDTO('https://example.com/sitemap-pages.xml', '2026-07-01'),
    ['loc' => 'https://example.com/sitemap-news.xml', 'lastmod' => '2026-07-02'],
];

echo "--- The index of several sitemaps ---\n" . $indexRenderer->renderIndex($indexEntries) . "\n\n";

$generator = new SitemapGeneratorService();
$urls = [
    new SitemapUrlDTO('https://example.com/generated-1'),
    new SitemapUrlDTO('https://example.com/generated-2'),
];
$result = $generator->generateUrlSitemap($urls);

echo "--- The same with SitemapGeneratorService ---\n" . $result->xml . "\n";
