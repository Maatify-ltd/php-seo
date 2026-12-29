<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;

echo "--- Generic SEO Preset ---\n";

$genericPreset = SeoPagePresetFactory::generic(
    'My Awesome Website',
    'A description of my awesome website.',
    [
        'canonicalUrl' => 'https://example.com/',
        'imageUrl' => 'https://example.com/logo.png',
        'siteName' => 'MySite',
        'locale' => 'en_US',
    ],
);

echo $genericPreset->html . "\n\n";

echo "--- Ecommerce Product Preset ---\n";

$productPreset = EcommerceSeoPresetFactory::productDetail(
    'Super Cool T-Shirt - MySite',
    'Buy this super cool t-shirt.',
    [
        'name' => 'Super Cool T-Shirt',
        'image' => ['https://example.com/tshirt.png'],
        'sku' => 'TSHIRT-001',
        'price' => '19.99',
        'currency' => 'USD',
        'availability' => 'https://schema.org/InStock',
    ],
    [
        'canonicalUrl' => 'https://example.com/product/tshirt',
        'imageUrl' => 'https://example.com/tshirt.png',
        'siteName' => 'MySite',
    ],
);

echo $productPreset->html . "\n\n";
echo "The same preset as data:\n";
echo json_encode($productPreset, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n\n";

echo "--- Content Article Preset ---\n";

$articlePreset = ContentSeoPresetFactory::article(
    // The headline of the article too.
    'How to Write Code',
    'A guide on writing better code.',
    [
        'image' => ['https://example.com/coding.jpg'],
        'datePublished' => '2026-10-26T10:00:00Z',
        'author' => 'Jane Doe',
    ],
    [
        'canonicalUrl' => 'https://example.com/blog/how-to-write-code',
    ],
);

echo $articlePreset->html . "\n\n";

echo "--- Local Business Preset ---\n";

$localBusinessPreset = LocalBusinessSeoPresetFactory::businessHome(
    'Joe\'s Plumbing',
    'Best plumbing in town.',
    [
        'name' => 'Joe\'s Plumbing',
        'image' => ['https://example.com/storefront.jpg'],
        'telephone' => '555-1234',
        'address' => [
            'streetAddress' => '123 Main St',
            'addressLocality' => 'Anytown',
            'addressRegion' => 'CA',
            'postalCode' => '12345',
            'addressCountry' => 'US',
        ],
    ],
    [
        'canonicalUrl' => 'https://example.com/',
    ],
);

echo $localBusinessPreset->html . "\n\n";
