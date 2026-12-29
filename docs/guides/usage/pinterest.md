# Pinterest

[Back to the usage guide](../USAGE_GUIDE.md)

A Rich Pin shows data from your page, such as the price. Pinterest reads it from the tags that this package already writes for
products and articles, so those pages need no extra code.

| Page | What Pinterest needs | How to write it |
|---|---|---|
| [Product](https://developers.pinterest.com/docs/web-features/product-rich-pins/) | `og:title`, `og:type`, `product:price:amount`, `product:price:currency` | A [product preset](page-presets.md) with `price` and `currency` |
| [Article](https://developers.pinterest.com/docs/web-features/article-rich-pins/) | `og:title`, `og:description`, `og:type` | An [article preset](page-presets.md) with a description |
| [Recipe](https://developers.pinterest.com/docs/web-features/recipe-rich-pins/) | A recipe with a name and `ingredients`, documented as attributes of your HTML | The recipe builder, or your template. See below |

**Recipes:** Pinterest documents only attributes in the HTML, microdata or h-recipe, which this package does not write. The
[recipe builder](json-ld.md) writes JSON-LD, with the name `recipeIngredient` that Google wants. Pinterest does not say that it reads that, but
it did in [our check](#check-the-result). If you need what Pinterest documents, write the attributes in your template.

**Products:** Pinterest [shows the product data](https://help.pinterest.com/en/business/article/rich-pins) only when the product is in stock and
you follow its merchant guidelines.

[`pinterest.php`](../../../examples/pinterest.php) prints a page with all the product data, and a page that nobody can save.

## A product

```php
use Maatify\Seo\Social\Builder\OpenGraphBuilder;

echo (new OpenGraphBuilder())
    ->setTitle('Blue Shirt')
    ->setType('product')
    ->setProductBrand('Example')
    ->setProductAvailability('in stock')
    ->setProductPrice('15.00', 'USD')
    ->setProductSalePrice('10.00', 'USD', '2027-11-20T08:00+00:00', '2027-11-30T23:59+00:00')
    ->toHtml();
```

```html
<meta property="og:title" content="Blue Shirt">
<meta property="og:type" content="product">
<meta property="product:brand" content="Example">
<meta property="product:availability" content="in stock">
<meta property="og:price:amount" content="15.00">
<meta property="og:price:currency" content="USD">
<meta property="product:price:amount" content="15.00">
<meta property="product:price:currency" content="USD">
<meta property="product:sale_price:amount" content="10.00">
<meta property="product:sale_price:currency" content="USD">
<meta property="product:sale_price_dates:start" content="2027-11-20T08:00+00:00">
<meta property="product:sale_price_dates:end" content="2027-11-30T23:59+00:00">
<meta property="og:brand" content="Example">
<meta property="og:availability" content="instock">
<meta property="og:price:standard_amount" content="15.00">
<meta property="og:price:start_date" content="2027-11-20T08:00+00:00">
<meta property="og:price:end_date" content="2027-11-30T23:59+00:00">
```

A product preset writes the same tags from `brand`, `availability`, `price`, `salePrice`, `salePriceStart`, and `salePriceEnd`.
The last five tags are only for Pinterest. The others are also for a [Facebook catalog](facebook.md).

**A sale:** Pinterest reads the price of today from `product:price:amount`. Facebook does not say which price it expects there during a sale, and
this package writes the full price, for the reason in the [Facebook guide](facebook.md#fill-a-product-catalog). So a Pin may show the old price during a sale. The JSON-LD of a product preset has the reduced price, but Pinterest does
not say which one it prefers. If you need the reduced price on Pinterest and do not use a Facebook catalog, call `useSalePriceForPinterest()`, or pass
`'useSalePrice' => true` in the `pinterest` key below, while the sale runs. The package then writes the reduced price there, and the old one stays
in `og:price:standard_amount`.

## More product data

Pinterest documents more optional tags. The product presets write these from the keys that you already pass:

| Tag | Data key |
|---|---|
| `og:rating`, `og:rating_scale`, `og:rating_count` | `aggregateRating`. The scale is `bestRating`, or 5. A `bestRating` that is not a whole number writes no tag |
| `og:isbn`, `og:upc`, or `og:ean` | One of them: a correct `isbn` of 13 digits, or a correct `gtin` of 12 digits, or one of 8 or 13 digits |

The key `pinterest` holds the rest. All its keys are optional:

```php
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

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
```

| Key | Method of `OpenGraphBuilder` | Tag |
|---|---|---|
| `colors` | `addProductColor()` | `product:color`, `product:color:map`, `product:color:image`. The `map` is the closest color of `OpenGraphBuilder::PRODUCT_COLORS` |
| `shippingCountries` | `setProductShippingCountries()` | `og:availability:destinations`, one for each country. Two capital letters, or only `All` |
| `relatedUrls` | `setProductRelatedUrls()` | `og:see_also`, at most six pages on the same domain |
| `referencedUrls` | `setProductReferencedUrls()` | `og:referenced`, at most six pages, also on other domains |
| `expirationTime` | `setProductExpirationTime()` | `product:expiration_time`, the date when you stop selling the product |
| `useSalePrice` | `useSalePriceForPinterest()` | The reduced price in `og:price:amount` and `product:price:amount` |

For the rating, the method is `setProductRating()`. Pinterest reads at most six images. The package writes all images of the product, with the
sharing image first.

## Own the site

Copy the name and the value of the tag that Pinterest shows you in its settings to
[`siteVerification()`](page-head.md#site-icon-and-ownership). See
[Claim your website](https://help.pinterest.com/en/business/article/claim-your-website).

## Stop people from saving

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

$seo = (new FluentSeoBuilder())
    ->title('My photos')
    ->crawlerRobots('pinterest', 'nopin'); // <meta name="pinterest" content="nopin">
```

This is the [tag of Pinterest](https://help.pinterest.com/en/business/article/prevent-saves-to-pinterest-from-your-site) that stops saves from
the page. A person can still copy an image.

## The crawler

[`Pinterestbot`](https://help.pinterest.com/en/business/article/pinterestbot) follows `Allow`, `Disallow`, and `Crawl-delay` in
[robots.txt](robots.md#robotstxt). It counts a `Crawl-delay` above 1 second as 1. Pinterest reads robots.txt only
from the main domain, not from a subdomain.

## Check the result

This page follows the documentation of Pinterest on December 28, 2026. New data in a Pin can take up to 24 hours.

We saved Pins of four temporary pages, and looked at them a day later, on December 29, 2026:

- A page with the JSON-LD of the recipe builder, and no recipe attributes in its HTML, showed the total time, the servings, and the ingredients.
  It also showed diet labels, such as Vegan, that the page did not hold.
- Three product pages, with a sale price, with `useSalePriceForPinterest()`, and with the product data only in JSON-LD, showed the title and the
  description, and no price. The pages sold nothing. So the check does not show which price Pinterest reads during a sale.
