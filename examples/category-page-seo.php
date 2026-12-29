<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ItemListJsonLdBuilder;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

// The products of the category, in the order of the page. Your application reads them from its database.
$products = [
    'https://example.com/products/super-widget-pro',
    'https://example.com/products/basic-widget',
];

$list = new ItemListJsonLdBuilder();
foreach ($products as $url) {
    $list->addItemUrl($url);
}

echo (new FluentSeoBuilder())
    ->title('Widgets | Example Store')
    ->description('Browse our collection of high quality widgets.')
    ->canonical('https://example.com/widgets')
    ->siteName('Example Store')
    ->openGraphImage('https://example.com/images/widgets.jpg')
    ->schemas([
        (new BreadcrumbJsonLdBuilder())
            ->addItem('Home', 'https://example.com/')
            ->addItem('Widgets', 'https://example.com/widgets'),
        $list,
    ])
    ->render() . "\n";
