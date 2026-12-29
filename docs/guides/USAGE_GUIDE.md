# Maatify SEO Library Usage Guide

## Overview

You give the package the data of a page, and it returns finished HTML, JSON-LD, or XML as a string or a DTO. It works with any framework, or without one.

In these guides, the Host is your application: the code that installs the package and calls it.

| The package | Your application |
| --- | --- |
| builds head tags, JSON-LD, sitemaps, and `robots.txt` | puts the output in its templates and sends the responses |
| stores SEO titles and redirects, with its own tables and PDO repositories | gives the PDO connection and creates the tables |
| says which redirect fits a request | sends the redirect |
| checks metadata, maps the responses of Google and Bing, and prepares IndexNow requests | sends the requests and keeps the credentials |

Your application also owns its URLs and slugs: how they are made, kept unique, and changed. To let the package build canonical and redirect URLs,
implement [`HostUrlGeneratorInterface`](usage/service-setup.md#3-say-how-your-urls-look).

### Requirements

- PHP 8.4 or a later PHP 8 version, with the `ctype`, `filter`, `json`, `pdo`, and `xmlwriter` extensions.
- A free license: this package and `maatify/php-persistence` are proprietary, so [ask for the authorization](../../README.md#license) before you use them.
- `maatify/exceptions` and `maatify/php-persistence`, which Composer installs with the package. The second one needs the `pdo_mysql` extension.
- MySQL, only if you store SEO titles or redirects. Everything else works without a database.

### What the package does not do

- It sends no HTTP request or response, and it has no routes, controllers, templates, or admin pages.
- It does not make slugs or remember old ones.
- It does not promise a place or a rich result in Google. A search engine decides that itself.

This guide shows how to do each task. The [canonical Package Reference](../../SEO_PACKAGE_REFERENCE.md) has the exact contract and the list of all public classes.

## Which class do I start with?

For the head of a page, choose one of these. All of them give the same kind of HTML. `SeoPageRenderService` returns data, which `SeoHeadHtmlRenderer` turns into this HTML:

| Your page | Start with |
| --- | --- |
| Any page. You have its title, URL, and image. | [`FluentSeoBuilder`](usage/page-head.md#fluentseobuilder) |
| A common page, such as a product, a category, an article, or a business. You have its record as an array, and want the JSON-LD written for you. | [A page preset](usage/page-presets.md#page-presets) |
| A page whose title and description your team edits in the database. | [`SeoPageRenderService`](usage/service-setup.md) |
| A page whose values you already hold in a `MetaTagsDTO`. | [`SeoHeadHtmlRenderer`](usage/page-head.md#render-a-metatagsdto) |

Start with `FluentSeoBuilder` when you are not sure. You can add any JSON-LD builder to it with `schema()`.

## Capability decision map

Each task has a page that explains it, and a file that you can run. To find the name of a builder method, see
[Builder methods](usage/builder-methods.md).

| If you need to… | Start here | Runnable example |
| --- | --- | --- |
| render a complete HTML `<head>` | [Basic head rendering](usage/page-head.md#render-a-metatagsdto) | [`basic-head-render.php`](../../examples/basic-head-render.php) |
| keep metadata as reusable DTO data or render separate head sections | [Rendered output DTO](usage/page-head.md#render-separate-sections) | [`basic-head-render.php`](../../examples/basic-head-render.php) |
| build metadata fluently | [Fluent builder](usage/page-head.md#fluentseobuilder) | [`fluent-builder.php`](../../examples/fluent-builder.php), [`product-page-seo.php`](../../examples/product-page-seo.php), [`category-page-seo.php`](../../examples/category-page-seo.php) |
| resolve defaults, SEO overrides, and a Host-generated canonical | [Meta generation](usage/metadata-overrides.md) | [`seo-override-meta-generation.php`](../../examples/seo-override-meta-generation.php) |
| generate JSON-LD or Product/Offer/variant structures | [JSON-LD](usage/json-ld.md), [advanced product data](usage/product-data.md) | [`jsonld-builders.php`](../../examples/jsonld-builders.php), [`advanced-product-structured-data.php`](../../examples/advanced-product-structured-data.php) |
| write JSON-LD for a shop, an event, a job, a recipe, a video, or an author | [Choose a builder](usage/json-ld.md#choose-a-builder) | [`jsonld-page-types.php`](../../examples/jsonld-page-types.php) |
| adapt optional Spatie schema objects | [Spatie adapter](usage/json-ld.md#optional-spatie-schema-adapter) | [`schema-output.php`](../../examples/schema-output.php) |
| render sitemap URL-set XML with extensions | [Sitemap URL-set](usage/sitemaps.md#sitemap-xml) | [`sitemap-output.php`](../../examples/sitemap-output.php) |
| render sitemap index XML | [Sitemap index](usage/sitemaps.md#sitemap-index-xml) | [`sitemap-output.php`](../../examples/sitemap-output.php) |
| generate sitemaps as DTO results | [Sitemap generator](usage/sitemaps.md#sitemapgeneratorservice) | [`sitemap-output.php`](../../examples/sitemap-output.php) |
| produce `robots.txt` or a robots meta directive | [Robots output](usage/robots.md#robotstxt), [robots meta](usage/robots.md#meta-robots-directives) | [`robots-output.php`](../../examples/robots-output.php), [`meta-robots-canonical.php`](../../examples/meta-robots-canonical.php) |
| keep a page out of search results | [Keep a page out of search results](usage/page-head.md#keep-a-page-out-of-search-results) | [`keep-out-of-search.php`](../../examples/keep-out-of-search.php) |
| build canonical URLs | [Canonical and hreflang](usage/canonical-and-hreflang.md) | [`meta-robots-canonical.php`](../../examples/meta-robots-canonical.php) |
| compose hreflang links | [Hreflang generation](usage/canonical-and-hreflang.md) | [`hreflang-generation.php`](../../examples/hreflang-generation.php) |
| render Open Graph and Twitter-compatible tags | [Social metadata](usage/social-metadata.md) | [`social-builders.php`](../../examples/social-builders.php) |
| share pages on Facebook, or fill a Facebook product catalog | [Facebook](usage/facebook.md) | [`facebook.php`](../../examples/facebook.php) |
| show a title and image when someone shares a link in WhatsApp, X, LinkedIn, or Telegram | [Link previews](usage/link-previews.md) | [`link-previews.php`](../../examples/link-previews.php) |
| compose common page metadata and schemas | [Page presets](usage/page-presets.md#page-presets) | [`seo-page-presets.php`](../../examples/seo-page-presets.php) |
| compose one page payload and then render it | [Page rendering](usage/page-presets.md#page-rendering) | [`seo-page-render.php`](../../examples/seo-page-render.php) |
| save SEO titles or redirects in the database | [Service setup](usage/service-setup.md) | [`pdo-persistence-wiring.php`](../../examples/pdo-persistence-wiring.php) |
| manage or resolve redirects and SEO overrides | [Admin-domain utilities](usage/redirects-and-admin.md) | [`redirect-management.php`](../../examples/redirect-management.php), [`seo-override-meta-generation.php`](../../examples/seo-override-meta-generation.php) |
| build search-result or social preview data | [Admin previews](usage/redirects-and-admin.md#admin-previews) | [`admin-previews.php`](../../examples/admin-previews.php) |
| import or export package metadata | [Metadata import/export](usage/redirects-and-admin.md#metadata-importexport) | [`import-export.php`](../../examples/import-export.php) |
| answer the errors of the package in your application | [Error handling](INTEGRATION_GUIDE.md#8-error-handling) | [`exception-handling.php`](../../examples/exception-handling.php), [`provider-failure-handling.php`](../../examples/provider-failure-handling.php) |
| validate, score, or report on metadata | [Validation](usage/validation.md) | [`seo-validation.php`](../../examples/seo-validation.php), [`product-seo-audit.php`](../../examples/product-seo-audit.php) |
| check a page against the rules of Google, robots.txt, sitemaps, or Open Graph | [Protocol and provider checks](usage/protocol-and-provider-checks.md) | [`protocol-provider-diagnostics.php`](../../examples/protocol-provider-diagnostics.php) |
| map Search Console inspection evidence | [Search Console](usage/search-console.md) | [`search-console-response-mapping.php`](../../examples/search-console-response-mapping.php) |
| read clicks, impressions, and positions from Search Console | [Performance reports](usage/search-console.md#performance-reports) | [`search-console-analytics.php`](../../examples/search-console-analytics.php) |
| appear in Bing, or choose how Copilot uses your pages | [Bing](usage/bing.md) | [`bing.php`](../../examples/bing.php) |
| appear in Yandex, Seznam, or Baidu | [Yandex, Seznam, and Baidu](usage/regional-search-engines.md) | [`regional-search-engines.php`](../../examples/regional-search-engines.php) |
| show your products and articles on Pinterest | [Pinterest](usage/pinterest.md) | [`pinterest.php`](../../examples/pinterest.php) |
| choose how ChatGPT, Perplexity, Claude, Gemini, and Apple use your pages | [AI crawlers](usage/ai-crawlers.md) | [`ai-crawlers.php`](../../examples/ai-crawlers.php) |
| read search queries, traffic, and crawl problems from Bing | [Bing Webmaster reports](usage/bing-webmaster.md) | [`bing-webmaster-reports.php`](../../examples/bing-webmaster-reports.php) |
| tell Bing and other search engines about changed pages | [IndexNow](usage/index-now.md) | [`index-now.php`](../../examples/index-now.php) |
| map Merchant Center product diagnostics | [Merchant Center](usage/merchant-center.md) | [`merchant-center-diagnostics.php`](../../examples/merchant-center-diagnostics.php) |

To place the output in plain PHP, Slim, Laravel, or Symfony, see
[Templates and frameworks](usage/templates-and-frameworks.md).

The examples run without a network, and the Google responses in them are samples, not data of a real site.

Each page shows the input, the call, and the result. When a call can fail or leaves a step to your application, the page says so.

## Common Mistakes

| Mistake | What happens | Do this |
| --- | --- | --- |
| Escaping the rendered head again in the template | The page shows the tags as text. | The output is already escaped. Print it as it is: `{!! $seoHtml !!}` in Blade, `{{ seoHtml\|raw }}` in Twig, `<?= $seoHtml ?>` in PHP. |
| Passing escaped text, such as `Tom &amp; Jerry` | The title shows `&amp;`. | Pass plain text. The package escapes it. |
| Passing a path to `canonical()` | It throws `SeoInvalidArgumentException`. | Pass an absolute URL, or join the parts with [`CanonicalUrlBuilder`](usage/canonical-and-hreflang.md). |
| Writing a second `<title>` or description in the template | Search engines read two values. | Let the package write them, and remove the ones of the template. |
| Sending a sitemap or `robots.txt` without its content type | Crawlers may not read the file. | Send `Content-Type: application/xml` for a sitemap and `text/plain` for `robots.txt`. The package returns only the string. |
| Blocking a page in `robots.txt` to remove it from search results | A crawler that cannot open the page never reads its `noindex`. | Allow the page, and [call `noIndex()`](usage/page-head.md#keep-a-page-out-of-search-results). |
| Reading "valid" as "ranks" or "gets a rich result" | The checks cover the data only. | Test the live page in the tools of the search engine too. |
| Using `SpatieSchemaAdapter` without the package | The adapter has no Spatie objects to convert. | Install `spatie/schema-org`. It is optional. |
