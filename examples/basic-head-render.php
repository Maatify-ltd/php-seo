<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

$metaTags = new MetaTagsDTO(
    title: 'My Basic Webpage - Example.com',
    description: 'This is a basic example of rendering SEO head tags.',
    canonicalUrl: 'https://example.com/basic-page',
    robots: 'index,follow',
    openGraphTitle: 'My Basic Webpage',
    openGraphDescription: 'This is a basic example of rendering SEO head tags via OpenGraph.',
    openGraphUrl: 'https://example.com/basic-page',
    openGraphType: 'website',
    openGraphImage: 'https://example.com/images/basic-page.jpg',
    twitterCard: 'summary_large_image',
    twitterTitle: 'My Basic Webpage',
    twitterDescription: 'This is a basic example of rendering SEO head tags.',
    twitterImage: 'https://example.com/images/basic-page.jpg',
);

$schemaArray = [
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    'name' => 'My Basic Webpage',
    'description' => 'This is a basic example of rendering SEO head tags.',
];

$renderer = new SeoHeadHtmlRenderer();

echo "--- The HTML for <head> ---\n";
echo $renderer->render($metaTags, [$schemaArray]) . "\n\n";

echo "--- The same HTML in separate sections ---\n";
echo json_encode($renderer->renderDto($metaTags, [$schemaArray]), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
