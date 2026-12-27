# Page Head

[Back to the usage guide](../USAGE_GUIDE.md)

Title, description, canonical, robots, social tags, and JSON-LD of one page, as HTML.

## FluentSeoBuilder

The `FluentSeoBuilder` provides a convenient, chainable API for constructing your SEO data without needing to instantiate DTOs manually upfront.

```php
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

$schemaDto = new JsonLdSchemaDTO([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'Maatify SEO',
]);

$builder = (new FluentSeoBuilder())
    ->title('Builder Output Showcase')
    ->description('Built through FluentSeoBuilder.')
    ->canonical('https://example.test/builder')
    ->robots('index,follow')
    ->openGraphTitle('Builder OG title')
    ->openGraphDescription('Builder OG description')
    ->openGraphType('website')
    ->openGraphUrl('https://example.test/builder')
    ->openGraphImage('https://cdn.example.test/builder-og.png')
    ->twitterCard('summary_large_image')
    ->twitterTitle('Builder Twitter title')
    ->twitterDescription('Builder Twitter description')
    ->twitterImage('https://cdn.example.test/builder-twitter.png');

$builder->schema($schemaDto)->render();
$fullHtml = $builder->schemas([[
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'name' => 'Builder breadcrumbs',
]])->render();

// $fullHtml is the observable result below.
```

The code above uses the same metadata and schema values as the executed
[`observable-output-showcase.php`](../../../examples/observable-output-showcase.php)
fixture; its second render produces:

```html
<title>Builder Output Showcase</title>
<meta name="description" content="Built through FluentSeoBuilder.">
<link rel="canonical" href="https://example.test/builder">
<meta name="robots" content="index,follow">
<meta property="og:title" content="Builder OG title">
<meta property="og:description" content="Builder OG description">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.test/builder">
<meta property="og:image" content="https://cdn.example.test/builder-og.png">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Builder Twitter title">
<meta name="twitter:description" content="Builder Twitter description">
<meta name="twitter:image" content="https://cdn.example.test/builder-twitter.png">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Organization","name":"Maatify SEO"}</script>
<script type="application/ld+json">{"@context":"https://schema.org","@type":"BreadcrumbList","name":"Builder breadcrumbs"}</script>
```

Use `FluentSeoBuilder` when one call site owns a compact per-page chain. Use a
`MetaTagsDTO` and individual renderers when the Host already has DTO data or
needs to place head sections separately.

`canonical()` accepts only an absolute HTTP or HTTPS URL. It removes whitespace
around the URL, and throws `SeoInvalidArgumentException` for a path such as
`/about`. Use `CanonicalUrlBuilder` to join a base URL and a path. The page
presets follow the same rule.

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

These values have no default, so set them when you need them:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

echo (new FluentSeoBuilder())
    ->title('Running Shoes')
    ->canonical('https://example.com/shoes')
    ->siteName('Example Store')
    ->locale('en_US')
    ->openGraphImage('https://example.com/shoes.jpg')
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
<meta property="og:image:alt" content="A pair of red running shoes">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@example">
<meta name="twitter:title" content="Running Shoes">
<meta name="twitter:image" content="https://example.com/shoes.jpg">
<meta name="twitter:image:alt" content="A pair of red running shoes">
```

For the dates of an article (`article:published_time`), use the article presets or `OpenGraphBuilder`.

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
    ->setUrl('https://example.com')
    ->setSearchAction('https://example.com/search?q={search_term_string}');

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
Running that fixture produces the following tags. The renderer escapes HTML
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
basic-head fixture; `full_html` is the concatenation shown in [Render a MetaTagsDTO](#render-a-metatagsdto).

```php
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

$renderer = new SeoHeadHtmlRenderer();

// Assuming $metaTags and $schemas are already created:
$dto = $renderer->renderDto($metaTags, $schemas);

// The DTO provides access to specific sections:
echo $dto->metaHtml;         // Outputs <title>, <meta name="description">, <link rel="canonical">, <meta name="robots">
echo $dto->openGraphHtml;    // Outputs the rendered Open Graph section
echo $dto->twitterCardHtml;  // Outputs the rendered Twitter compatibility section
echo $dto->jsonLdHtml;       // Outputs the rendered JSON-LD script section
echo $dto->fullHtml;         // Output the concatenated complete head HTML
```

These selected individual section values use the exact inputs from the
preceding basic-head snippet and the runnable
[`basic-head-render.php`](../../../examples/basic-head-render.php) fixture:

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

> **Twitter/X compatibility boundary:** Twitter Card builders and rendering remain
> available for compatibility. The architecture audit source-verified Open Graph
> behavior but did not source-verify Twitter/X provider conformance; this guide does
> not make a stronger provider claim.
