# Advanced Product Structured Data

[Back to the usage guide](../USAGE_GUIDE.md)

Product structured data supports both scalar offer setters for simple cases and explicit offer composition for more complex e-commerce schemas.

## Scalar Offers and Explicit Offers API

Setting price and currency directly on `ProductJsonLdBuilder` (for example, `setPrice('10.00')`) maintains an implicit `Offer` array and remains supported.
The JSON holds each price as text, such as `"10.00"`. Pass a price as text too: a float keeps at most six decimals, and `19.90` as a float becomes `"19.9"`.
An offer that you write as an array stays as given.

However, if you need typed `Offer` objects, multiple offers, or an `AggregateOffer`, use the **Explicit Offers API**: `setOffers()` and `addOffer()`.

*Warning: Passing a non-empty value to `setOffers()` or using `addOffer()` places the builder into explicit state. Once in explicit state, calling legacy implicit offer methods (like `setPrice()`) will immediately throw a `JsonLdBuildException`, and so does `addOffer()` after `setPrice()`. (Note: `setOffers()` with no arguments or an empty array `[]` removes the offers, also the one that `setPrice()` made. You can call `setPrice()` again after it).*

## Product with Explicit Offer

Using `setOffers()` allows you to inject fully typed builders:

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$seller = (new OrganizationJsonLdBuilder())->setName('My Awesome Store');
$offer = (new OfferJsonLdBuilder())
    ->setPrice('29.99')
    ->setPriceCurrency('USD')
    ->setAvailability('https://schema.org/InStock')
    ->setSeller($seller);

$product = (new ProductJsonLdBuilder())
    ->setName('Premium Widget')
    ->setDescription('A very nice widget.')
    ->setGtin('0123456789012')
    ->setMpn('PW-01')
    ->setOffers($offer);

echo (new JsonLdScriptRenderer())->render($product);
```

The runnable [`advanced-product-structured-data.php`](../../../examples/advanced-product-structured-data.php)
example returns this Product + Offer script for those inputs:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Premium Widget","description":"A very nice widget.","gtin":"0123456789012","mpn":"PW-01","offers":{"@type":"Offer","price":"29.99","priceCurrency":"USD","availability":"https://schema.org/InStock","seller":{"@type":"Organization","name":"My Awesome Store"}}}</script>
```

## Product with AggregateOffer

To indicate a price range, use the `AggregateOfferJsonLdBuilder`:

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\AggregateOfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$aggregateOffer = (new AggregateOfferJsonLdBuilder())
    ->setLowPrice('10.00')
    ->setHighPrice('50.00')
    ->setPriceCurrency('USD')
    ->setOfferCount(15)
    ->setOffers(
        (new OfferJsonLdBuilder())->setPrice('29.99')->setPriceCurrency('USD'),
        (new OfferJsonLdBuilder())->setPrice('34.99')->setPriceCurrency('CAD'),
    );

$product = (new ProductJsonLdBuilder())
    ->setName('Widget Collection')
    ->setOffers($aggregateOffer);

echo (new JsonLdScriptRenderer())->render($product);
```

The same example emits this AggregateOffer when given the input above:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Widget Collection","offers":{"@type":"AggregateOffer","lowPrice":"10.00","highPrice":"50.00","priceCurrency":"USD","offerCount":15,"offers":[{"@type":"Offer","price":"29.99","priceCurrency":"USD"},{"@type":"Offer","price":"34.99","priceCurrency":"CAD"}]}}</script>
```

## Multiple Offers

You can use `addOffer()` to build a list, or pass variadic arguments/arrays to `setOffers()`:

```php
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$offer1 = (new OfferJsonLdBuilder())->setPrice('29.99')->setPriceCurrency('USD');
$offer2 = (new OfferJsonLdBuilder())->setPrice('34.99')->setPriceCurrency('CAD');

$product = (new ProductJsonLdBuilder())
    ->setName('International Widget')
    ->addOffer($offer1)
    ->addOffer($offer2)
    ->addOffer(['@type' => 'Offer', 'price' => '24.99', 'priceCurrency' => 'EUR']);

echo (new JsonLdScriptRenderer())->render($product);
```

This exact `addOffer()` sequence in the runnable example returns:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"International Widget","offers":[{"@type":"Offer","price":"29.99","priceCurrency":"USD"},{"@type":"Offer","price":"34.99","priceCurrency":"CAD"},{"@type":"Offer","price":"24.99","priceCurrency":"EUR"}]}</script>
```

## ProductGroup and Product Variants

To represent a parent product containing multiple variants, use `ProductGroupJsonLdBuilder` and link `ProductJsonLdBuilder` variants.

```php
use Maatify\Seo\JsonLd\Builder\ProductGroupJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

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

echo (new JsonLdScriptRenderer())->render($productGroup);
```

The example renders this ProductGroup for those exact inputs:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"ProductGroup","name":"Classic T-Shirt","productGroupID":"TSHIRT-BASE","brand":{"@type":"Brand","name":"Maatify Apparel"},"variesBy":["https://schema.org/color","https://schema.org/size"],"hasVariant":[{"@type":"Product","name":"Classic T-Shirt, Red, L","sku":"TS-RED-L","image":"https://example.com/images/t-shirt-red.jpg","color":"Red","size":"L","offers":{"@type":"Offer","price":"19.99","priceCurrency":"USD","availability":"https://schema.org/InStock"}},{"@type":"Product","name":"Classic T-Shirt, Blue, M","sku":"TS-BLU-M","image":"https://example.com/images/t-shirt-blue.jpg","color":"Blue","size":"M","offers":{"@type":"Offer","price":"19.99","priceCurrency":"USD","availability":"https://schema.org/InStock"}}]}</script>
```

Google requires a name, an image, and an offer with a price for each variant, and shows no merchant listing
without them, as its [merchant listing](https://developers.google.com/search/docs/appearance/structured-data/merchant-listing) page says. Its [product variants](https://developers.google.com/search/docs/appearance/structured-data/product-variants) page lists the
properties. The package does not check them.

## Linking Child to Parent (Variant Relationship)

If you are rendering the child `Product` schema page, you can declare its relationship back to the parent `ProductGroup` using `setIsVariantOf()` or `setInProductGroupWithID()`. One of them is enough: `setIsVariantOf('TSHIRT-BASE')` writes the group as an object, and `setInProductGroupWithID('TSHIRT-BASE')` writes only its ID:

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$childProduct = (new ProductJsonLdBuilder())
    ->setName('Classic T-Shirt, Red, L')
    ->setSku('TS-RED-L')
    ->setImage('https://example.com/images/t-shirt-red.jpg')
    ->setColor('Red')
    ->setSize('L')
    ->setPrice('19.99')
    ->setCurrency('USD')
    ->setAvailability('InStock')
    ->setIsVariantOf('TSHIRT-BASE');

echo (new JsonLdScriptRenderer())->render($childProduct);
```

That exact child-variant input returns this JSON-LD script:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Classic T-Shirt, Red, L","sku":"TS-RED-L","image":"https://example.com/images/t-shirt-red.jpg","color":"Red","size":"L","offers":{"@type":"Offer","price":"19.99","priceCurrency":"USD","availability":"https://schema.org/InStock"},"isVariantOf":{"@type":"ProductGroup","productGroupID":"TSHIRT-BASE"}}</script>
```

*Note: The builders ensure that nested `@context` tags are automatically stripped from typed builders during output, while the root builder retains its context. Raw array contexts are not touched. Builders and `SchemaGeneratorService` provide generic Schema.org generation; they are independent of Google Rich Results and Merchant eligibility. The current validation boundary is scoped structural and property-range semantic validation for selected types, not complete provider eligibility proof.*

These outputs are the complete script strings printed by the runnable example;
they are not hand-built JSON projections. See
[`advanced-product-structured-data.php`](../../../examples/advanced-product-structured-data.php)
for the corresponding executable scenarios.
