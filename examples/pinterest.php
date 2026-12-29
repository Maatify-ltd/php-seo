<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

// A product page with the data that only Pinterest reads.
$page = SeoPagePresetFactory::product('Blue Shirt', 'A cotton shirt.', [
    'name' => 'Blue Shirt',
    'price' => '15.00',
    'currency' => 'USD',
    'salePrice' => '10.00',
    'availability' => 'InStock',
    'image' => 'https://example.com/shirt.jpg',
    'aggregateRating' => ['ratingValue' => 4.5, 'ratingCount' => 113],
    'pinterest' => [
        'colors' => [
            ['name' => 'Sky', 'map' => 'blue', 'image' => 'https://example.com/shirt-sky.jpg'],
            ['name' => 'Hazel', 'map' => 'brown'],
        ],
        'shippingCountries' => ['EG', 'SA'],
        'relatedUrls' => ['https://example.com/trousers'],
        'referencedUrls' => ['https://example.org/cotton'],
        'expirationTime' => '2027-12-31',
        // Only while the sale runs, and only if you do not use a Facebook catalog.
        'useSalePrice' => true,
    ],
], ['canonicalUrl' => 'https://example.com/shirt']);

echo $page->html . "\n\n";

// A page whose images nobody can save.
echo (new FluentSeoBuilder())
    ->title('My photos')
    ->crawlerRobots('pinterest', 'nopin')
    ->withoutSocialDefaults()
    ->render() . "\n";
