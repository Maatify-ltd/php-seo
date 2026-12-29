<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;

$url = 'https://example.com/products/super-widget-pro';
$image = 'https://example.com/images/super-widget-pro.jpg';

$product = (new ProductJsonLdBuilder())
    ->setName('Super Widget Pro')
    ->setDescription('A widget for professionals.')
    ->setSku('WIDGET-PRO-100')
    ->setBrand('WidgetCorp')
    ->setImage($image)
    ->setUrl($url)
    ->setPrice('49.99')
    ->setCurrency('USD')
    ->setAvailability(ItemAvailabilityEnum::InStock);

echo (new FluentSeoBuilder())
    ->title('Super Widget Pro | Example Store')
    ->description('A widget for professionals.')
    ->canonical($url)
    ->siteName('Example Store')
    ->openGraphType('product')
    ->openGraphImage($image)
    ->openGraphTags((new OpenGraphBuilder())->setProductPrice('49.99', 'USD'))
    ->schema($product)
    ->render() . "\n";
