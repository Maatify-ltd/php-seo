# Facebook

[Back to the usage guide](../USAGE_GUIDE.md)

Facebook and the other apps of Meta read tags in the head of your page. This page shows which tags to write for [sharing a link](#share-a-link) and for [a product catalog](#fill-a-product-catalog).

[`facebook.php`](../../../examples/facebook.php) runs the code of this page.

## Share a link

A link shows the title, description, and image of the page. `FluentSeoBuilder` takes them from the page:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

echo (new FluentSeoBuilder())
    ->title('Blue Shirt')
    ->description('A cotton shirt in four sizes.')
    ->canonical('https://example.com/shirts/blue')
    ->siteName('Example Store')
    ->locale('en_US')
    ->openGraphImage('https://example.com/shirts/blue.jpg', width: 1200, height: 630)
    ->openGraphImageAlt('A folded blue shirt')
    ->renderDto()->openGraphHtml;
```

```html
<meta property="og:title" content="Blue Shirt">
<meta property="og:description" content="A cotton shirt in four sizes.">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.com/shirts/blue">
<meta property="og:site_name" content="Example Store">
<meta property="og:locale" content="en_US">
<meta property="og:image" content="https://example.com/shirts/blue.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="A folded blue shirt">
```

Facebook has [these rules for the image](https://developers.facebook.com/docs/sharing/webmasters/images). The package does not open the image, so check them yourself:

- At least 200 x 200 pixels and at most 8 MB. For the best display, use 1200 x 630 pixels or a larger image of the same shape.
- Write its width and height. Without them, the first person who shares the page may see no image.
- To change an image, give it a new URL, because Facebook keeps the old one.

For a page that shows several languages at the same URL, name the other ones: `setAlternateLocales()` of `OpenGraphBuilder`, or the
`alternateLocales` option of a page preset. Facebook can then ask for the same URL with one of them in `fb_locale`, such as
`?fb_locale=ar_AR`. [Meta described this in 2013](https://developers.facebook.com/blog/post/2013/11/11/605/): your application should
answer with the tags in that language. In our check, Facebook sent such a request, but we did not test a translated preview.

For WhatsApp, X, LinkedIn, and Telegram, see [Link previews](link-previews.md). WhatsApp needs a smaller image file.

For an article, a video, more images, or `fb:app_id`, see [`openGraphTags()`](page-head.md#fluentseobuilder).

## Fill a product catalog

Facebook can read your products from their pages into a catalog for ads and shops. It does this only on pages with the Meta Pixel, which
this package does not write. The [product page presets](page-presets.md#page-presets) write the tags from your product data:

```php
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;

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

echo $page->html;
```

```html
<title>Blue Shirt</title>
<meta name="description" content="A cotton shirt in four sizes.">
<link rel="canonical" href="https://example.com/shirts/blue">
<meta name="robots" content="index, follow">
<meta property="og:title" content="Blue Shirt">
<meta property="og:description" content="A cotton shirt in four sizes.">
<meta property="og:type" content="product">
<meta property="og:url" content="https://example.com/shirts/blue">
<meta property="og:image" content="https://example.com/shirts/blue.jpg">
<meta property="og:image" content="https://example.com/shirts/blue-back.jpg">
<meta property="product:brand" content="Example">
<meta property="product:availability" content="in stock">
<meta property="product:condition" content="new">
<meta property="og:price:amount" content="15.00">
<meta property="og:price:currency" content="USD">
<meta property="product:price:amount" content="15.00">
<meta property="product:price:currency" content="USD">
<meta property="product:sale_price:amount" content="10.00">
<meta property="product:sale_price:currency" content="USD">
<meta property="product:sale_price_dates:start" content="2027-11-20T08:00+00:00">
<meta property="product:sale_price_dates:end" content="2027-11-30T23:59+00:00">
<meta property="product:retailer_item_id" content="shirt-blue-m">
<meta property="product:item_group_id" content="shirt">
<meta property="product:gtin" content="4011200296908">
<meta property="product:category" content="212">
<meta property="og:brand" content="Example">
<meta property="og:availability" content="instock">
<meta property="og:price:standard_amount" content="15.00">
<meta property="og:price:start_date" content="2027-11-20T08:00+00:00">
<meta property="og:price:end_date" content="2027-11-30T23:59+00:00">
<meta property="og:ean" content="4011200296908">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Blue Shirt">
<meta name="twitter:description" content="A cotton shirt in four sizes.">
<meta name="twitter:image" content="https://example.com/shirts/blue.jpg">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Blue Shirt","description":"A cotton shirt in four sizes.","url":"https://example.com/shirts/blue","productID":"shirt-blue-m","inProductGroupWithID":"shirt","gtin":"4011200296908","brand":{"@type":"Brand","name":"Example"},"offers":{"@type":"Offer","priceCurrency":"USD","price":"10.00","availability":"https://schema.org/InStock","itemCondition":"https://schema.org/NewCondition","validFrom":"2027-11-20T08:00+00:00","priceValidUntil":"2027-11-30T23:59+00:00","priceSpecification":{"@type":"UnitPriceSpecification","priceType":"https://schema.org/StrikethroughPrice","price":"15.00","priceCurrency":"USD"}},"image":["https://example.com/shirts/blue.jpg","https://example.com/shirts/blue-back.jpg"]}</script>
```

The [catalog reference](https://developers.facebook.com/documentation/ads-commerce/catalog/reference) requires the description, URL, image,
brand, availability, condition, price, and `retailerItemId`. The other keys are optional:

| Key | Use |
|---|---|
| `salePrice` | The reduced price. Pass it only while the page shows it, and keep `price` as the price without the discount. The JSON-LD then has the reduced price as the price of the offer, and the old one beside it, [as Google expects](https://developers.google.com/search/docs/appearance/structured-data/merchant-listing). It must be lower than `price`. A price of `0` means no sale |
| `salePriceStart`, `salePriceEnd` | The start and end of the sale, with a time and an offset such as `+02:00` or `Z`. The tags leave out the seconds. Without a sale, both keys are ignored |
| `itemGroupId` | One ID for all variants of a product, such as its sizes and colors |
| `gtin` | The barcode number. Its tag is written only for 8, 12, 13, or 14 digits with a correct last digit |
| `googleProductCategory` | The name or ID of a category in the [product taxonomy of Google](https://support.google.com/merchants/answer/6324436). It is not the `category` key, which is your own name for the JSON-LD |
| `mpn` | The part number from the manufacturer, also written in the JSON-LD |
| `gender` | `female`, `male`, or `unisex` |
| `isbn` | The number of a book. Its tag is written only for a correct number of 13 digits, with or without dashes and spaces |
| `facebookCondition` | A more exact word than `condition`: `new`, `refurbished`, `used`, `used_like_new`, `used_good`, `used_fair`, `open_box_new`, or `cpo`, a certified used vehicle. The JSON-LD still uses `condition`, so pass both |
| `customLabels` | A list of at most five texts for your ads, each of at most 100 characters, such as `Summer sale`. A longer text throws `SeoInvalidArgumentException`. The first one is `product:custom_label_0`. Visitors can read them in the page, so do not write internal notes |

Each image can also be an array with its text for people who cannot see it, such as
`['url' => 'https://example.com/shirts/blue.jpg', 'alt' => 'A folded blue shirt']`.

These keys are for the product page presets, not for `offerLanding()` or the items of a list page.

Facebook does not say which price `product:price:amount` has during a sale. This package keeps the full price there, because the
reference describes a sale price as lower than the full price.

Facebook cuts a tag value after 500 bytes, which is about 250 Arabic letters. It reads no JSON-LD from a page with more than 120,000 bytes
of it. The package does not check either limit.

Without the presets, use `OpenGraphBuilder`: `setProductSalePrice()`, `setProductItemGroupId()`, `setProductGtin()`,
`setProductCategory()`, `setProductMfrPartNo()`, `setProductGender()`, `setProductIsbn()`, and `setProductCustomLabels()` beside the methods in [Social metadata](social-metadata.md). Facebook can also read a product from its JSON-LD. There
it takes your ID from `productID`, so call `setProductID()` on `ProductJsonLdBuilder`. The presets do this for you.

## Let Facebook read the page

`facebookexternalhit` reads your page when someone shares its link, so do not block it in `robots.txt` or in your firewall. Meta also has
crawlers for AI and ads, which you can block without it. See [the crawlers of Meta](robots.md#the-crawlers-of-meta).

## Check the result

Facebook reads only a page that is open on the internet. After you publish, enter its URL in the
[Sharing Debugger](https://developers.facebook.com/tools/debug/), which shows what Facebook found and can read the page again after a change.

Without `fb:app_id`, the tool warns that a required property is missing. The preview works without it: the ID is only for
[Facebook Insights](https://developers.facebook.com/docs/sharing/webmasters).

On 2026-12-28, the tool read a product page of this package. It showed the title, description, and image in the preview, and that warning was the only one.
It does not show the price or the other catalog tags, so these follow the documentation of Meta but were not tested with a real catalog.
