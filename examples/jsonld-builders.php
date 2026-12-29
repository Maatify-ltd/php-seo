<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$renderer = new JsonLdScriptRenderer();

// --- Product JSON-LD Builder ---
$productBuilder = new ProductJsonLdBuilder();
$productBuilder
    ->setName('Maatify Demo Product')
    ->setDescription('A demo product showcasing the JSON-LD Builder.')
    ->setSku('DEMO-PROD-01')
    ->setBrand('Maatify')
    ->setImage('https://example.com/images/product.jpg')
    ->setCategory('Software')
    ->setUrl('https://example.com/products/demo-product')
    ->setCurrency('USD')
    ->setPrice('29.99')
    ->setAvailability(ItemAvailabilityEnum::InStock)
    ->setCondition(OfferItemConditionEnum::NewCondition)
    ->setAggregateRating(4.9, 150);

echo "--- Product ---\n" . $renderer->render($productBuilder) . "\n\n";

// --- Article JSON-LD Builder ---
$articleBuilder = ArticleJsonLdBuilder::blogPosting();
$articleBuilder
    ->setHeadline('How to Use JSON-LD Builders')
    ->setDescription('A comprehensive guide to structured data in Maatify.')
    ->setUrl('https://example.com/blog/how-to-use-json-ld-builders')
    ->setImage([
        'https://example.com/images/article-1x1.jpg',
        'https://example.com/images/article-16x9.jpg',
    ])
    ->setAuthor('Jane Doe')
    ->setPublisher('Maatify Media')
    ->setDatePublished('2026-10-01T10:00:00+00:00')
    ->setDateModified('2026-10-05T12:30:00+00:00')
    ->setMainEntityOfPage('https://example.com/blog/how-to-use-json-ld-builders')
    ->setKeywords(['SEO', 'JSON-LD', 'PHP']);

echo "--- Blog post ---\n" . $renderer->render($articleBuilder) . "\n\n";

// --- Breadcrumb JSON-LD Builder ---
$breadcrumbBuilder = new BreadcrumbJsonLdBuilder();
$breadcrumbBuilder
    ->addBreadcrumb('Home', 'https://example.com')
    ->addBreadcrumb('Blog', 'https://example.com/blog')
    ->addBreadcrumb('How to Use JSON-LD Builders', 'https://example.com/blog/how-to-use-json-ld-builders');

echo "--- Breadcrumb ---\n" . $renderer->render($breadcrumbBuilder) . "\n";
