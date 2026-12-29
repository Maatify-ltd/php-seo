# Page Head

[Back to the usage guide](../USAGE_GUIDE.md)

Title, description, canonical, robots, social tags, and JSON-LD of one page, as HTML.

## FluentSeoBuilder

Set the values of the page, and print the result inside `<head>`:

```php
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
    ->render();
```

```html
<title>Running Shoes | Example Store</title>
<meta name="description" content="Light shoes for every road.">
<link rel="canonical" href="https://example.com/shoes">
<meta name="robots" content="index,follow">
<meta property="og:title" content="Running Shoes | Example Store">
<meta property="og:description" content="Light shoes for every road.">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.com/shoes">
<meta property="og:image" content="https://example.com/images/shoes.jpg">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Running Shoes | Example Store">
<meta name="twitter:description" content="Light shoes for every road.">
<meta name="twitter:image" content="https://example.com/images/shoes.jpg">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","position":1,"name":"Home","item":"https://example.com/"},{"@type":"ListItem","position":2,"name":"Shoes","item":"https://example.com/shoes"}]}</script>
```

[`fluent-builder.php`](../../../examples/fluent-builder.php) runs this code. [`product-page-seo.php`](../../../examples/product-page-seo.php) and
[`category-page-seo.php`](../../../examples/category-page-seo.php) build a product page and a category page in the same way.

Use `FluentSeoBuilder` when one call site owns a compact per-page chain. Use a
`MetaTagsDTO` and individual renderers when the Host already has DTO data or
needs to place head sections separately.

`canonical()` accepts only an absolute HTTP or HTTPS URL. It removes whitespace
around the URL, and throws `SeoInvalidArgumentException` for a path such as
`/about`. Use `CanonicalUrlBuilder` to join a base URL and a path. The page
presets follow the same rule.

The title is required: `render()` without one, or `title()` with only spaces, throws `SeoInvalidArgumentException`.

You do not need to repeat the social values. A value that you do not set comes
from the page:

| Tag | Default |
| --- | --- |
| `og:title`, `og:description`, `og:url` | the title, description, and canonical URL of the page |
| `og:type` | `website` |
| `og:image` | none; `twitterImage()` does not fill it |
| `twitter:title`, `twitter:description` | the Open Graph value that you set, or the page title and description |
| `twitter:image` | the Open Graph image |
| `twitter:image:alt` | `openGraphImageAlt()`, when the image comes from Open Graph too |
| `twitter:card` | `summary_large_image` with a Twitter image, or `summary` without one |

`null` means the default. An empty string leaves out one tag. To write only the
values that you set, for example when `SocialPreviewBuilder` writes these tags,
call `withoutSocialDefaults()`.

The methods have the names of the tags: `openGraphTitle()`, `openGraphDescription()`, `openGraphUrl()`, `openGraphType()`,
`openGraphImage()`, `twitterTitle()`, `twitterDescription()`, `twitterImage()`, `twitterImageAlt()`, and `twitterCard()`.

These values have no default, so set them when you need them:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

echo (new FluentSeoBuilder())
    ->title('Running Shoes')
    ->canonical('https://example.com/shoes')
    ->siteName('Example Store')
    ->locale('en_US')
    ->openGraphImage('https://example.com/shoes.jpg', width: 1200, height: 630)
    ->openGraphImageAlt('A pair of red running shoes')
    ->twitterSite('@example')
    ->render();
```

```html
<title>Running Shoes</title>
<link rel="canonical" href="https://example.com/shoes">
<meta name="robots" content="index,follow">
<meta property="og:title" content="Running Shoes">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.com/shoes">
<meta property="og:site_name" content="Example Store">
<meta property="og:locale" content="en_US">
<meta property="og:image" content="https://example.com/shoes.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="A pair of red running shoes">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@example">
<meta name="twitter:title" content="Running Shoes">
<meta name="twitter:image" content="https://example.com/shoes.jpg">
<meta name="twitter:image:alt" content="A pair of red running shoes">
```

The size is in pixels. With it, Facebook can [show the image on the first share](https://developers.facebook.com/docs/sharing/webmasters/images).

For the Open Graph tags without a method here, such as the price of a product, the dates of an article, a video,
more images, or `fb:app_id`, pass an `OpenGraphBuilder` that has only these values:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;

echo (new FluentSeoBuilder())
    ->title('Running Shoes')
    ->openGraphType('product')
    ->openGraphTags((new OpenGraphBuilder())->setProductPrice('1500.00', 'EGP'))
    ->renderDto()->openGraphHtml;
```

```html
<meta property="og:title" content="Running Shoes">
<meta property="og:type" content="product">
<meta property="og:price:amount" content="1500.00">
<meta property="og:price:currency" content="EGP">
<meta property="product:price:amount" content="1500.00">
<meta property="product:price:currency" content="EGP">
```

A title, description, type, URL, site name, or locale in that builder throws, because it has a method here.
Set the first image with `openGraphImage()`, because the Twitter tags and the validators read only that one.
The same image in the other builder is left out with its size and text, so pass these to `openGraphImage()` and `openGraphImageAlt()`.
[Social Metadata](social-metadata.md) lists what `OpenGraphBuilder` can write.

`schema()` and `schemas()` accept a JSON-LD builder, a `JsonLdSchemaDTO`, or an array.
They read a builder when you call them, so a later change to it has no effect on the page.

For a page in several languages, add each version with `hreflang()`, the page itself included. The links are written
after the canonical and robots tags:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

echo (new FluentSeoBuilder())
    ->title('Running Shoes')
    ->canonical('https://example.com/en/shoes')
    ->hreflang('en', 'https://example.com/en/shoes')
    ->hreflang('ar', 'https://example.com/ar/shoes')
    ->hreflang('x-default', 'https://example.com/en/shoes')
    ->withoutSocialDefaults()
    ->render();
```

```html
<title>Running Shoes</title>
<link rel="canonical" href="https://example.com/en/shoes">
<meta name="robots" content="index,follow">
<link rel="alternate" hreflang="en" href="https://example.com/en/shoes">
<link rel="alternate" hreflang="ar" href="https://example.com/ar/shoes">
<link rel="alternate" hreflang="x-default" href="https://example.com/en/shoes">
```

`hreflangLinks()` accepts all of them in one array, such as `['en' => 'https://example.com/en/shoes']`. The page presets
have the `hreflang` option, and `RenderSeoPageCommand` has `hreflangLinks`. Both accept the same array.

The builder also exposes `renderDto()` when the Host needs individual output
sections.

## Keep a page out of search results

For a page such as a cart or an account page, call `noIndex()`:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

echo (new FluentSeoBuilder())
    ->title('Your Cart')
    ->noIndex()
    ->withoutSocialDefaults()
    ->render();
```

```html
<title>Your Cart</title>
<meta name="robots" content="noindex">
```

[`keep-out-of-search.php`](../../../examples/keep-out-of-search.php) runs this code, and shows the header for a file such as a PDF.

For other rules, pass them to `robots()`, such as `robots('noindex, nofollow')`, or a `MetaRobotsBuilder`. In a page preset, use the `robots` option:
`['robots' => 'noindex']`. [Robots](robots.md#meta-robots-directives) explains the rules.

For rules that only one crawler follows, call `crawlerRobots()`, such as `crawlerRobots('bingbot', 'nosnippet')`, or use the `crawlerRobots`
option of a page preset. They add to the general rules. For Yandex and Seznam, see
[what they do not follow](regional-search-engines.md). The search preview and the `robots` value of a preset show only the general rules.

Do not block the page in `robots.txt`: a crawler that cannot open the page never reads its `noindex`.

## Site icon and ownership

`favicon()` writes the icon of the site, and `siteVerification()` writes the tag that proves to a search engine that you
own the site. Google reads both from the home page:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

echo (new FluentSeoBuilder())
    ->title('Example Store')
    ->favicon('/favicon.png')
    ->siteVerification('google-site-verification', 'your-token')
    ->withoutSocialDefaults()
    ->render();
```

```html
<title>Example Store</title>
<meta name="robots" content="index,follow">
<link rel="icon" href="/favicon.png">
<meta name="google-site-verification" content="your-token">
```

Pass only the `content` value of the tag that the search engine gives you, not the whole tag. Other names are
`msvalidate.01` for Bing and `yandex-verification` for Yandex. Call it again to add the token of another owner.

Google requires a square icon of at least 8x8 pixels, and recommends one larger than 48x48
([favicon](https://developers.google.com/search/docs/appearance/favicon-in-search)). The package does not check the image.
The page presets have no option for these tags.

## Homepage example

The following end-to-end example uses the current public builders to prepare a
homepage's metadata, social tags, and JSON-LD. Run it from the project root after
installing dependencies; the host application remains responsible for placing the
rendered string in the document `<head>` and returning the HTTP response.

```php
<?php

declare(strict_types=1);

require getcwd() . '/vendor/autoload.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebSiteJsonLdBuilder;

$organizationSchema = (new OrganizationJsonLdBuilder())
    ->setName('Maatify SEO')
    ->setUrl('https://example.com');

$websiteSchema = (new WebSiteJsonLdBuilder())
    ->setName('Example Homepage')
    ->setUrl('https://example.com');

$homepageSeo = (new FluentSeoBuilder())
    ->title('Example Homepage')
    ->description('Discover the latest updates from Example.')
    ->canonical('https://example.com')
    ->openGraphImage('https://example.com/images/homepage.jpg')
    ->schemas([$websiteSchema, $organizationSchema]);

$headHtml = $homepageSeo->render();

// The host template places $headHtml inside <head>.
// The host controller/framework sends the final HTTP response.
echo $headHtml;
```

## Render a MetaTagsDTO

You can generate SEO head tags by creating a `MetaTagsDTO` and rendering it with the `SeoHeadHtmlRenderer`. This helper outputs standard HTML strings.

```php
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

// 1. Prepare your data
$metaTags = new MetaTagsDTO(
    title: 'My Basic Webpage - Example.com',
    description: 'This is a basic example of rendering SEO head tags.',
    canonicalUrl: 'https://example.com/basic-page',
    robots: 'index,follow',
    openGraphTitle: 'My Basic Webpage',
    openGraphDescription: 'This is a basic example of rendering SEO head tags via OpenGraph.',
    openGraphUrl: 'https://example.com/basic-page',
    openGraphType: 'website',
    openGraphImage: 'https://example.com/images/basic-page.jpg',
    twitterCard: 'summary_large_image',
    twitterTitle: 'My Basic Webpage',
    twitterDescription: 'This is a basic example of rendering SEO head tags.',
    twitterImage: 'https://example.com/images/basic-page.jpg'
);

$schemas = [
    [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'My Basic Webpage',
        'description' => 'This is a basic example of rendering SEO head tags.',
    ]
];

// 2. Render to a full HTML string
$renderer = new SeoHeadHtmlRenderer();
$headHtml = $renderer->render($metaTags, $schemas);

// 3. Inject $headHtml into your template (e.g., in `<head>`)
echo $headHtml;
```

The inputs above match [`basic-head-render.php`](../../../examples/basic-head-render.php).
Running that example produces the following tags. The renderer escapes HTML
attribute/text values; line breaks and attribute ordering are not an API
contract.

```html
<title>My Basic Webpage - Example.com</title>
<meta name="description" content="This is a basic example of rendering SEO head tags.">
<link rel="canonical" href="https://example.com/basic-page">
<meta name="robots" content="index,follow">
<meta property="og:title" content="My Basic Webpage">
<meta property="og:description" content="This is a basic example of rendering SEO head tags via OpenGraph.">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.com/basic-page">
<meta property="og:image" content="https://example.com/images/basic-page.jpg">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="My Basic Webpage">
<meta name="twitter:description" content="This is a basic example of rendering SEO head tags.">
<meta name="twitter:image" content="https://example.com/images/basic-page.jpg">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"WebPage","name":"My Basic Webpage","description":"This is a basic example of rendering SEO head tags."}</script>
```

The renderer returns a string. Put it in the Host template and let the Host
send the final HTTP response; it does not write to the response itself.

## Render separate sections

If you prefer to inject individual sections of the SEO markup into different parts of your template layout, you can use the `renderDto()` method to obtain a `SeoHeadHtmlDTO`.

The complete serialized `SeoHeadHtmlDTO` has five keys: `meta_html`,
`open_graph_html`, `twitter_card_html`, `json_ld_html`, and `full_html`. The
JSON output below is a selected view of the four individual sections for the
basic-head example; `full_html` is the concatenation shown in [Render a MetaTagsDTO](#render-a-metatagsdto).

```php
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

$renderer = new SeoHeadHtmlRenderer();

// Assuming $metaTags and $schemas are already created:
$dto = $renderer->renderDto($metaTags, $schemas);

// The DTO provides access to specific sections:
echo $dto->metaHtml;         // Outputs the title, description, canonical, robots, hreflang, site icon, and ownership tags
echo $dto->openGraphHtml;    // Outputs the rendered Open Graph section
echo $dto->twitterCardHtml;  // Outputs the rendered Twitter compatibility section
echo $dto->jsonLdHtml;       // Outputs the rendered JSON-LD script section
echo $dto->fullHtml;         // Output the concatenated complete head HTML
```

These selected individual section values use the exact inputs from the
preceding basic-head snippet and the runnable
[`basic-head-render.php`](../../../examples/basic-head-render.php) example:

```json
{
  "meta_html": "<title>My Basic Webpage - Example.com</title>\n<meta name=\"description\" content=\"This is a basic example of rendering SEO head tags.\">\n<link rel=\"canonical\" href=\"https://example.com/basic-page\">\n<meta name=\"robots\" content=\"index,follow\">",
  "open_graph_html": "<meta property=\"og:title\" content=\"My Basic Webpage\">\n<meta property=\"og:description\" content=\"This is a basic example of rendering SEO head tags via OpenGraph.\">\n<meta property=\"og:type\" content=\"website\">\n<meta property=\"og:url\" content=\"https://example.com/basic-page\">\n<meta property=\"og:image\" content=\"https://example.com/images/basic-page.jpg\">",
  "twitter_card_html": "<meta name=\"twitter:card\" content=\"summary_large_image\">\n<meta name=\"twitter:title\" content=\"My Basic Webpage\">\n<meta name=\"twitter:description\" content=\"This is a basic example of rendering SEO head tags.\">\n<meta name=\"twitter:image\" content=\"https://example.com/images/basic-page.jpg\">",
  "json_ld_html": "<script type=\"application/ld+json\">{\"@context\":\"https://schema.org\",\"@type\":\"WebPage\",\"name\":\"My Basic Webpage\",\"description\":\"This is a basic example of rendering SEO head tags.\"}</script>"
}
```

`fullHtml` is the complete concatenated HTML string shown in
[Render a MetaTagsDTO](#render-a-metatagsdto). Use this DTO when the Host template places sections independently;
use `render()` when the Host wants one complete head string. The runnable
example prints the complete field values.

> **Twitter/X:** The Open Graph tags were checked against the Open Graph protocol.
> The Twitter Card tags were not checked against the documentation of X, so [test
> how X shows your page](link-previews.md#check-the-result).
