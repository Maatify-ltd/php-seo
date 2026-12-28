# Pinterest

[Back to the usage guide](../USAGE_GUIDE.md)

A Rich Pin shows data from your page, such as the price. Pinterest reads it from the tags that this package already writes for
products and articles, so those pages need no extra code.

| Page | What Pinterest needs | How to write it |
|---|---|---|
| [Product](https://developers.pinterest.com/docs/web-features/product-rich-pins/) | `og:title`, `og:type`, `product:price:amount`, `product:price:currency` | A [product preset](page-presets.md) with `price` and `currency` |
| [Article](https://developers.pinterest.com/docs/web-features/article-rich-pins/) | `og:title`, `og:description`, `og:type` | An [article preset](page-presets.md) with a description |
| [Recipe](https://developers.pinterest.com/docs/web-features/recipe-rich-pins/) | A recipe in the attributes of your HTML, with a name and `ingredients` | In your template. See below |

**Recipes:** Pinterest documents only attributes in the HTML, microdata or h-recipe, which this package does not write. The
[recipe builder](json-ld.md) writes JSON-LD, with the name `recipeIngredient` that Google wants. Pinterest does not say whether it reads that.

**Products:** Pinterest [shows the product data](https://help.pinterest.com/en/business/article/rich-pins) only when the product is in stock and
you follow its merchant guidelines.

## A product

```php
use Maatify\Seo\Social\Builder\OpenGraphBuilder;

echo (new OpenGraphBuilder())
    ->setTitle('Blue Shirt')
    ->setType('product')
    ->setProductBrand('Example')
    ->setProductAvailability('in stock')
    ->setProductPrice('15.00', 'USD')
    ->setProductSalePrice('10.00', 'USD', '2026-11-20T08:00+00:00', '2026-11-30T23:59+00:00')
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
<meta property="product:sale_price_dates:start" content="2026-11-20T08:00+00:00">
<meta property="product:sale_price_dates:end" content="2026-11-30T23:59+00:00">
<meta property="og:brand" content="Example">
<meta property="og:availability" content="instock">
<meta property="og:price:standard_amount" content="15.00">
<meta property="og:price:start_date" content="2026-11-20T08:00+00:00">
<meta property="og:price:end_date" content="2026-11-30T23:59+00:00">
```

A product preset writes the same tags from `brand`, `availability`, `price`, `salePrice`, `salePriceStart`, and `salePriceEnd`.
The last five tags are only for Pinterest. The others are also for a [Facebook catalog](facebook.md).

**A sale:** Pinterest reads the price of today from `product:price:amount`, but Facebook wants the price without the discount there, and the
package writes that one. So a Pin may show the old price during a sale. The JSON-LD of a product preset has the reduced price, but Pinterest does
not say which one it prefers. If you need the reduced price on Pinterest and do not use a Facebook catalog, give the reduced price as `price`, and
no `salePrice`.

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
[robots.txt](robots.md#robotstxt). It counts a `Crawl-delay` above 1 second as 1.

## Check the result

This page follows the documentation of Pinterest on December 28, 2026. It was not tested with Pinterest. New data in a Pin can take up to 24 hours.
