<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;

// The tags that Facebook reads when someone shares a link.
echo (new FluentSeoBuilder())
    ->title('Blue Shirt')
    ->description('A cotton shirt in four sizes.')
    ->canonical('https://example.com/shirts/blue')
    ->siteName('Example Store')
    ->locale('en_US')
    ->openGraphImage('https://example.com/shirts/blue.jpg', width: 1200, height: 630)
    ->openGraphImageAlt('A folded blue shirt')
    ->renderDto()->openGraphHtml . "\n\n";

// A product page that Facebook can read into a catalog. The page also needs the Meta Pixel, which this package does not write.
$page = EcommerceSeoPresetFactory::productDetail(
    'Blue Shirt',
    'A cotton shirt in four sizes.',
    [
        'name' => 'Blue Shirt',
        'retailerItemId' => 'shirt-blue-m',
        'itemGroupId' => 'shirt',
        'brand' => 'Example',
        'gtin' => '4011200296908',
        'googleProductCategory' => '212',
        'price' => '15.00',
        'currency' => 'USD',
        'salePrice' => '10.00',
        'salePriceStart' => '2027-11-20T08:00+00:00',
        'salePriceEnd' => '2027-11-30T23:59+00:00',
        'availability' => 'InStock',
        'condition' => 'NewCondition',
        'image' => ['https://example.com/shirts/blue.jpg', 'https://example.com/shirts/blue-back.jpg'],
    ],
    ['canonicalUrl' => 'https://example.com/shirts/blue'],
);

echo $page->html . "\n";
