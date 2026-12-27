<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

function printSection(string $title, mixed $output): void
{
    echo "\n==============================\n";
    echo $title . "\n";
    echo "==============================\n";
    if (is_string($output)) {
        echo $output . "\n";
    } elseif (is_array($output) || $output instanceof JsonSerializable) {
        echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }
}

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
$fullHtml = $renderer->render($metaTags, [$schemaArray]);

printSection('MetaTagsDTO Instance', 'Configured basic meta tags.');
printSection('Basic JSON-LD Schema Array', $schemaArray);
printSection('Full Rendered SEO Head HTML', $fullHtml);
printSection('Rendered SEO Head Sections', $renderer->renderDto($metaTags, [$schemaArray]));
