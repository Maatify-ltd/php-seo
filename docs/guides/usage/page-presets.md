# Page Presets and Page Rendering

[Back to the usage guide](../USAGE_GUIDE.md)

Ready-made pages, and one service call that composes a page.

## Page presets

Page preset factories are package-provided composition helpers. They combine metadata, canonical/robots values, social tags, JSON-LD schemas, and ready-to-render head HTML into a `SeoPagePresetOutputDTO`; they do not choose Host routes or own business lifecycle policy.

```php
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;

$preset = EcommerceSeoPresetFactory::productDetail(
    'Super Cool T-Shirt - MySite',
    'Buy this super cool t-shirt.',
    [
        'name' => 'Super Cool T-Shirt',
        'image' => ['https://example.com/tshirt.png'],
        'sku' => 'TSHIRT-001',
        'price' => '19.99',
        'currency' => 'USD',
        'availability' => 'https://schema.org/InStock',
    ],
    [
        'canonicalUrl' => 'https://example.com/product/tshirt',
        'imageUrl' => 'https://example.com/tshirt.png',
        'siteName' => 'MySite',
    ],
);

$metaTags = $preset->metaTags;
$schemas = $preset->schemas;
$headHtml = $preset->html;
```

`SeoPagePresetOutputDTO` serializes these top-level fields: `meta_tags`,
`canonical_url`, `robots`, `social_tags`, `social_html`, `schemas`, `html`, and `hreflang_links`.
The following selected serialized values are flattened from the exact input
above; the runnable example prints the full nested DTO:

```json
{
  "meta_tags": {
    "title": "Super Cool T-Shirt - MySite",
    "description": "Buy this super cool t-shirt.",
    "canonical_url": "https://example.com/product/tshirt",
    "robots": "index, follow",
    "open_graph_type": "product",
    "open_graph_image": "https://example.com/tshirt.png",
    "twitter_card": "summary_large_image",
    "twitter_image": "https://example.com/tshirt.png"
  },
  "canonical_url": "https://example.com/product/tshirt",
  "robots": "index, follow",
  "social_tags[0]": {"name":"og:title","content":"Super Cool T-Shirt - MySite","attribute":"property"},
  "social_tags[15]": {"name":"twitter:image","content":"https://example.com/tshirt.png","attribute":"name"},
  "schemas[0]": {
    "@context":"https://schema.org",
    "@type":"Product",
    "name":"Super Cool T-Shirt",
    "description":"Buy this super cool t-shirt.",
    "url":"https://example.com/product/tshirt",
    "sku":"TSHIRT-001",
    "offers":{"@type":"Offer","priceCurrency":"USD","price":"19.99","availability":"https://schema.org/InStock"},
    "image":["https://example.com/tshirt.png"]
  }
}
```

These are all the presets. Each one takes the title and the description first, then the arguments of its row in this order:

| Factory | Methods | Arguments after the description |
|---|---|---|
| `SeoPagePresetFactory` | `generic()`, `home()` | `$options` |
| | `product()` | `$product`, `$options` |
| | `category()` | `$items`, `$options` |
| | `article()` | `$article`, `$options` |
| | `breadcrumb()` | `$breadcrumbs`, `$options` |
| `EcommerceSeoPresetFactory` | `productDetail()` | `$product`, `$options` |
| | `categoryListing()`, `searchResults()`, `brandPage()` | `$items`, `$options` |
| | `offerLanding()` | `$offer`, `$options` |
| `ContentSeoPresetFactory` | `article()`, `blogPost()`, `newsArticle()` | the article, `$options` |
| | `authorPage()` | `$author`, `$options` |
| | `tagPage()` | `$items`, `$options` |
| `LocalBusinessSeoPresetFactory` | `businessHome()`, `locationPage()` | `$business`, `$options` |
| | `servicePage()` | `$service`, `$business`, `$options` |
| | `contactPage()` | `$business`, `$contact`, `$options` |

A category page and the home page of a business:

```php
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;

$category = EcommerceSeoPresetFactory::categoryListing(
    'Running shoes',
    'All our running shoes.',
    [
        ['url' => 'https://example.com/shoes/alpha', 'name' => 'Alpha'],
        'https://example.com/shoes/beta',
    ],
    ['canonicalUrl' => 'https://example.com/shoes'],
);

$business = LocalBusinessSeoPresetFactory::businessHome(
    'Example Store in Cairo',
    'Shoes and repairs.',
    [
        'name' => 'Example Store',
        'telephone' => '+20 2 1234 5678',
        'address' => ['streetAddress' => '1 Nile St', 'addressLocality' => 'Cairo', 'addressCountry' => 'EG'],
    ],
    ['canonicalUrl' => 'https://example.com/', 'siteName' => 'Example Store'],
);
```

Every preset accepts these options. All of them are optional, and any other name throws
`SeoInvalidArgumentException`, so a typo such as `canonicalURL` cannot leave the page without a tag.

A `null` option has no value, the same as one that you leave out, so you can pass a value that your application may not have, such as
`'imageUrl' => $page->imageUrl`. Only `robots` throws for
`null`, because its default allows search engines to index the page. An empty string throws.

| Option | Value | Without it |
|---|---|---|
| `canonicalUrl` | the full URL of the page | built from `canonicalBaseUrl` and `canonicalPath`, or left out. Beside those two, `queryParams`, or `allowedQueryParams`, it throws |
| `canonicalBaseUrl`, `canonicalPath` | the site URL and the path of the page | a path such as `/shoes` needs `canonicalBaseUrl`; `queryParams` and `allowedQueryParams` throw without these two |
| `queryParams`, `allowedQueryParams` | the query of a canonical URL that is built from `canonicalPath`, and the names to keep in it, also in a query that `canonicalPath` already has; without `allowedQueryParams`, every parameter is kept | no query |
| `robots` | a string, a list of directives, or a `MetaRobotsBuilder` | `index, follow`, or `noindex, follow` in `searchResults()` |
| `crawlerRobots` | rules that only one crawler follows, by its name, such as `['bingbot' => 'ai-grounding:disallow']`; each value is like that of `robots` | left out |
| `imageUrl` | the full URL of the sharing image, for `og:image` and `twitter:image` | the first `image` of a product or an article, or no image tags. A product also writes its other images as `og:image` |
| `imageAlt` | the text of the sharing image for people who cannot see it, for `og:image:alt` and `twitter:image:alt` | the `alt` of the same image in a product, or left out, also when the page has no image |
| `imageWidth`, `imageHeight` | the size of the sharing image in pixels, for `og:image:width` and `og:image:height` | left out; Facebook then may [not show the image on the first share](https://developers.facebook.com/docs/sharing/webmasters/images) |
| `siteName` | `og:site_name`, and the name of the `WebSite` schema in `home()` and `businessHome()` | left out; the schema uses the title |
| `locale` | `og:locale`, such as `ar_EG` | left out |
| `alternateLocales` | a list of the other locales of the page, such as `['en_US']`, for `og:locale:alternate` | left out |
| `openGraphType` | `og:type` | `website`, `product`, or `article` |
| `twitterCard` | `summary` or `summary_large_image` | `summary_large_image` with an image, or `summary` without one |
| `twitterSite`, `twitterCreator` | the accounts of the site and the author, such as `@example` | left out |
| `facebookAppId` | `fb:app_id`, the ID of your Facebook app for Facebook Insights | left out; sharing works without it |
| `hreflang` | the language versions of the page, such as `['ar' => 'https://example.com/ar']`, the page itself included | no hreflang links |
| `breadcrumbs` | a list of arrays with `name` and the full `url` | no `BreadcrumbList` schema |
| `extraSchemas` | a list of schema arrays, `JsonLdSchemaDTO` objects, or JSON-LD builders | — |

The last breadcrumb may have a `null` `url`, which omits its `item`; Google then uses the URL of the page.

The data arrays accept these keys. Unlike the options, any other key is ignored, so that you can pass a record of your application as it is. The author, offer, and contact
data throw for a page option, such as `canonicalUrl` or `robots`, when you pass no options, because the options are then in the wrong place. The title and
description of the page come from the `$title` and `$description` parameters, not from these arrays.

| Data | Required keys | Optional keys |
|---|---|---|
| product | `name` | `sku`, `retailerItemId`, `itemGroupId`, `gtin`, `mpn`, `brand`, `category`, `googleProductCategory`, `gender`, `isbn`, `customLabels`, `facebookCondition`, `price`, `currency`, `salePrice`, `salePriceStart`, `salePriceEnd`, `availability`, `condition`, `image`, `aggregateRating`, `pinterest` |
| offer | — | `price`, `currency`, `availability`, `condition`, `seller` |
| article, blog post, news article | `author`, `datePublished` | `type`, `publisher`, `dateModified`, `image`, `section` |
| author | — | `name` |
| item of a list page | `url` (or `item`) | `name` |
| business | `name`, and one of `address`, `telephone`, `email`, or a canonical URL in the options | `logo`, `priceRange` |
| service | `name` | `serviceType`, `areaServed` |
| contact | — | `contactType` |

The `address` of a business is an array with the names of Schema.org: `streetAddress`, `addressLocality` (the city), `addressRegion`,
`postalCode`, and `addressCountry`, such as `EG`. The `seller` of an offer and the `areaServed` of a service are a name, or an array with
the properties of the schema, such as `['@type' => 'Person', 'name' => 'Mona']`. A name becomes an `Organization` or a `Place`.
The `publisher` of an article is also a name, or an array with the properties of an `Organization`, but the `author` is only a name.

Every other text must be a string, also an ID such as `sku`, `gtin`, or `retailerItemId`, so write `(string) $product->id`. The `image` of an
article is a URL or a list of URLs, without `alt`.

An item of a list page can also be a full URL string. The `aggregateRating` of a product is an array with `ratingValue`, and
`reviewCount` or `ratingCount`, for example `['ratingValue' => 4.5, 'reviewCount' => 12]`. The scale
is 1 to 5. For another scale, add `bestRating` and `worstRating`, such as `'bestRating' => 100`. A value outside the scale
throws. A count of `0` leaves the rating out. For reviews and other
product details, build the schema with `ProductJsonLdBuilder`.

A title, or a text directly in these arrays, that is empty or holds only spaces, also non-breaking ones, throws `SeoInvalidArgumentException`.
Pass `null` for a missing optional value, or leave its key out. The same is true inside `address`, `seller`, `areaServed`, `publisher`, and
`aggregateRating`, so an address of which every part is `null` counts as missing.

A value in a wrong format also throws: a `price` is a plain number such as `19.99` (the
[merchant listings](https://developers.google.com/search/docs/appearance/structured-data/merchant-listing) of Google need one above `0`), a
`currency` is a three-letter code such as `USD`, `datePublished` and `dateModified` are ISO 8601 dates such as
`2026-01-31` or `2026-01-31T09:00:00+02:00`, and an `image`, a `logo`, and the URL of a
breadcrumb or list item are full HTTP or HTTPS URLs. In PHP, `$date->format(DATE_ATOM)` gives the right date format.

A `salePrice` needs `price` and `currency`, and must be lower than `price`. `salePriceStart` and `salePriceEnd` need a time and an offset, such
as `2026-01-31T09:00+02:00`, and the end must be later than the start.

The `type` of an article preset is `Article`, `BlogPosting`, or `NewsArticle`, and any other
type throws `SeoInvalidArgumentException`. For another type, such as `TechArticle`, use
`SeoPagePresetFactory::generic()` and pass your own schema in `extraSchemas`.

Product presets set `og:type` to `product`. The [Open Graph protocol](https://ogp.me/#types)
does not define this type, but Pinterest [requires](https://developers.pinterest.com/docs/web-features/product-rich-pins/)
`product` or `og:product` when product Rich Pins use Open Graph. To use only types from the protocol, pass
`'openGraphType' => 'website'`, which also leaves out the tags below, as any type other than `product` and `og:product` does.

Product presets also write the tags that a [Facebook catalog](https://developers.facebook.com/documentation/ads-commerce/catalog/reference) reads:

| Tag | Data key |
|---|---|
| `product:brand` | `brand` |
| `product:availability` | `availability`, in the words of Facebook: `in stock` (also for `LimitedAvailability` and `OnlineOnly`), `out of stock` (also for `SoldOut`), `preorder` (also for `PreSale`), `available for order` (for `BackOrder` and `MadeToOrder`), or `discontinued`. `InStoreOnly` and `Reserved` have no such word, so they write no tag |
| `product:condition` | `condition`, as `new`, `refurbished`, or `used`. `DamagedCondition` writes no tag. `facebookCondition` replaces it with a more exact word of Facebook, such as `used_like_new` |
| `og:price:amount`, `og:price:currency`, `product:price:amount`, `product:price:currency` | `price` and `currency`, only when both are there |
| `product:retailer_item_id` | `retailerItemId`, your own ID of the product, as in your Facebook catalog. The `sku` is not used for it. The JSON-LD has it as `productID` |
| `product:sale_price:amount`, `product:sale_price:currency` | `salePrice` and `currency`. A `salePrice` of `0` means no sale. With a sale, the JSON-LD has the reduced price, and the old one beside it |
| `product:sale_price_dates:start`, `product:sale_price_dates:end` | `salePriceStart` and `salePriceEnd` |
| `product:item_group_id` | `itemGroupId`, which is `inProductGroupWithID` in the JSON-LD |
| `product:gtin` | `gtin`, only when it has 8, 12, 13, or 14 digits and its last digit is correct. The JSON-LD keeps any value |
| `product:category` | `googleProductCategory` |
| `product:mfr_part_no` | `mpn` |
| `product:gender` | `gender`: `female`, `male`, or `unisex` |
| `product:isbn` | `isbn`, only when it is a correct number of 13 digits; dashes and spaces are removed |
| `og:brand`, `og:availability`, `og:price:standard_amount`, `og:price:start_date`, `og:price:end_date` | the same keys as above, for [Pinterest](pinterest.md). The last three only with a `salePrice` |
| `og:rating`, `og:rating_scale`, `og:rating_count`, and `og:isbn`, `og:upc`, or `og:ean` | `aggregateRating`, and `isbn` or `gtin`, for [Pinterest](pinterest.md#more-product-data). Its colors, shipping countries, and other data are in the key `pinterest` |
| `product:custom_label_0` to `product:custom_label_4` | `customLabels`, a list of at most five texts of 100 characters |

An image of a product is a URL, or an array with a `url` and an `alt`, the text for people who cannot see it. The text is written as
`og:image:alt`, and the JSON-LD has only the URL. An `alt` that is `null` or blank is left out, and a repeated image keeps its first text.

Facebook builds a catalog from pages that use its Meta Pixel, which this package does not write. It requires the tags
up to `product:retailer_item_id`, and a description, a canonical URL, and an image. See the [Facebook guide](facebook.md) for an example. Without a key, its tag is left out. Sharing a link does not need the tags in the table.

`social_html` and `html` are newline-separated rendered strings. The runnable
[`seo-page-presets.php`](../../../examples/seo-page-presets.php) prints the HTML of four
presets, and the full DTO of the product. The preset composes from
Host-supplied page data; the Host chooses the route and delivers the result.

## Page rendering

Use `SeoPageRenderService` when a Host wants a single service call to combine `MetaGeneratorService` output with supplied JSON-LD schemas and optional breadcrumb data. A `RenderSeoPageCommand` carries Host entity identifiers and defaults plus those inputs. `render()` returns a `SeoPagePayloadDTO` containing `MetaTagsDTO` and generated schema DTOs; it does not return an HTTP response or write template output. A `SeoHeadHtmlRenderer` can render that payload after composition.

`RenderSeoPageCommand::$schemas` accepts values that implement `JsonSerializable`. The JSON-LD builders of the package implement it, so you can pass them directly, next to schema DTOs.

The executed example constructs `$seoPageRenderService` with an in-memory
override repository that has no records, `SchemaGeneratorService`, and a Host URL generator that
maps this page to `https://example.com/en/page/about`.

```php
use Maatify\Seo\JsonLd\DTO\WebPageSchemaDTO;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;

$payload = $seoPageRenderService->render(new RenderSeoPageCommand(
    entityType: 'page',
    entityId: '42',
    languageId: 1,
    defaultTitle: 'About Example.com',
    defaultDescription: 'Learn how Example.com helps teams publish discoverable content.',
    slug: 'about',
    robots: 'index,follow',
    schemas: [
        (new OrganizationJsonLdBuilder())->setName('Example.com')->setUrl('https://example.com/'),
        new WebPageSchemaDTO(
            name: 'About Example.com',
            url: 'https://example.com/en/page/about',
            description: 'Learn how Example.com helps teams publish discoverable content.',
        ),
    ],
));

$headHtml = (new SeoHeadHtmlRenderer())->renderPayload($payload);
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

The executed [`seo-page-render.php`](../../../examples/seo-page-render.php) returns
this serialized payload for the exact command above:

```json
{
  "meta_tags": {
    "title": "About Example.com",
    "description": "Learn how Example.com helps teams publish discoverable content.",
    "canonical_url": "https://example.com/en/page/about",
    "robots": "index,follow",
    "open_graph_title": "About Example.com",
    "open_graph_description": "Learn how Example.com helps teams publish discoverable content.",
    "open_graph_url": "https://example.com/en/page/about",
    "twitter_title": "About Example.com",
    "twitter_description": "Learn how Example.com helps teams publish discoverable content.",
    "open_graph_type": null,
    "open_graph_image": null,
    "twitter_card": null,
    "twitter_image": null,
    "open_graph_site_name": null,
    "open_graph_locale": null,
    "open_graph_image_alt": null,
    "twitter_site": null,
    "twitter_creator": null,
    "twitter_image_alt": null,
    "favicon_url": null,
    "site_verifications": [],
    "open_graph_image_width": null,
    "open_graph_image_height": null,
    "open_graph_tags": [],
    "crawler_robots": []
  },
  "schemas": [
    {
      "@context": "https://schema.org",
      "@graph": [
        {"@type":"Organization","name":"Example.com","url":"https://example.com/"},
        {"@type":"WebPage","name":"About Example.com","url":"https://example.com/en/page/about","description":"Learn how Example.com helps teams publish discoverable content."}
      ]
    }
  ],
  "redirect_decision": null,
  "sitemap_xml": null,
  "hreflang_links": []
}
```

The example also prints the HTML of `$headHtml`. The service reads the Organization builder when it renders the page. It composes the package payload; the Host
renders/places it and sends the HTTP response.

The sharing image, `og:type`, and `twitter:card` are `null` here, because the command has no `social`. Pass a
[`SocialDefaultsDTO`](service-setup.md#5-render-a-page) to fill them.

The renderer is a presentation step over the service payload. Use the lower-level builders and renderers directly when the Host needs a custom composition.

To look for a redirect in the same call, use `renderWithRedirectDecision($command, $requestedSlug, $requestedPath)`. It needs a
`RedirectManagerService` in the constructor, or it throws `SeoConfigurationException`. The Host applies the decision and sends the response.
