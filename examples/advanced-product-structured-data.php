<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\AggregateOfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductGroupJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$renderer = new JsonLdScriptRenderer();

// --- Scenario 1: Product with typed explicit Offer ---
$seller = (new OrganizationJsonLdBuilder())->setName('My Awesome Store');
$offer = (new OfferJsonLdBuilder())
    ->setPrice('29.99')
    ->setPriceCurrency('USD')
    ->setAvailability('https://schema.org/InStock')
    ->setSeller($seller);

$product1 = (new ProductJsonLdBuilder())
    ->setName('Premium Widget')
    ->setDescription('A very nice widget.')
    ->setGtin('0123456789012')
    ->setMpn('PW-01')
    ->setOffers($offer);

echo "--- 1. Product with Typed Offer ---\n" . $renderer->render($product1) . "\n\n";

// --- Scenario 2: Product with multiple Offers ---
$offer1 = (new OfferJsonLdBuilder())->setPrice('29.99')->setPriceCurrency('USD');
$offer2 = (new OfferJsonLdBuilder())->setPrice('34.99')->setPriceCurrency('CAD');

$product2 = (new ProductJsonLdBuilder())
    ->setName('International Widget')
    // using addOffer lifecycle
    ->addOffer($offer1)
    ->addOffer($offer2)
    // raw arrays are safely supported too
    ->addOffer(['@type' => 'Offer', 'price' => '24.99', 'priceCurrency' => 'EUR']);

echo "--- 2. Product with Multiple Offers ---\n" . $renderer->render($product2) . "\n\n";

// --- Scenario 3: Product with AggregateOffer ---
$aggOffer = (new AggregateOfferJsonLdBuilder())
    ->setLowPrice('10.00')
    ->setHighPrice('50.00')
    ->setPriceCurrency('USD')
    ->setOfferCount(15)
    ->setOffers($offer1, $offer2); // AggregateOffer can also contain offers

$product3 = (new ProductJsonLdBuilder())
    ->setName('Widget Collection')
    ->setOffers($aggOffer);

echo "--- 3. Product with AggregateOffer ---\n" . $renderer->render($product3) . "\n\n";

// --- Scenario 4: ProductGroup with multiple Product Variants ---
$redVariant = (new ProductJsonLdBuilder())
    ->setName('Classic T-Shirt, Red, L')
    ->setSku('TS-RED-L')
    ->setImage('https://example.com/images/t-shirt-red.jpg')
    ->setColor('Red')
    ->setSize('L')
    ->setPrice('19.99')
    ->setCurrency('USD')
    ->setAvailability('InStock');

$blueVariant = (new ProductJsonLdBuilder())
    ->setName('Classic T-Shirt, Blue, M')
    ->setSku('TS-BLU-M')
    ->setImage('https://example.com/images/t-shirt-blue.jpg')
    ->setColor('Blue')
    ->setSize('M')
    ->setPrice('19.99')
    ->setCurrency('USD')
    ->setAvailability('InStock');

$productGroup = (new ProductGroupJsonLdBuilder())
    ->setName('Classic T-Shirt')
    ->setProductGroupID('TSHIRT-BASE')
    ->setBrand('Maatify Apparel')
    ->setVariesBy(['https://schema.org/color', 'https://schema.org/size'])
    ->setHasVariant($redVariant, $blueVariant);

echo "--- 4. ProductGroup with Variants ---\n" . $renderer->render($productGroup) . "\n\n";

// --- Scenario 5: Product Variant linked to ProductGroup ---
$childProduct = (new ProductJsonLdBuilder())
    ->setName('Classic T-Shirt, Red, L')
    ->setSku('TS-RED-L')
    ->setImage('https://example.com/images/t-shirt-red.jpg')
    ->setColor('Red')
    ->setSize('L')
    ->setPrice('19.99')
    ->setCurrency('USD')
    ->setAvailability('InStock')
    ->setIsVariantOf('TSHIRT-BASE'); // The productGroupID of the group

echo "--- 5. Product Variant linked to ProductGroup ---\n" . $renderer->render($childProduct) . "\n";
