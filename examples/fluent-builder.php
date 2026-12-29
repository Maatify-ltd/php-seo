<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

echo (new FluentSeoBuilder())
    ->title('Running Shoes | Example Store')
    ->description('Light shoes for every road.')
    ->canonical('https://example.com/shoes')
    ->openGraphImage('https://example.com/images/shoes.jpg')
    ->schema(
        (new BreadcrumbJsonLdBuilder())
            ->addItem('Home', 'https://example.com/')
            ->addItem('Shoes', 'https://example.com/shoes'),
    )
    ->render() . "\n";
