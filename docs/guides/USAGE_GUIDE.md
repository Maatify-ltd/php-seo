# Maatify SEO Library Usage Guide

## Overview

The Maatify SEO library provides framework-agnostic tools for SEO metadata, schema generation (JSON-LD), redirects, and sitemaps.

For the current package contract and public runtime inventory, see the
[canonical Package Reference](../../SEO_PACKAGE_REFERENCE.md).

The Host owns entity URLs and slug generation, normalization, uniqueness, current values, history, and old-slug lookup. SEO requires no Slug library. A Host-provided slug may be passed only as an optional URL-generation input through the SEO-owned `HostUrlGeneratorInterface`; any integration with a separate Slug library belongs to the Host or an adapter.

**What it provides:**
*   Value Objects/DTOs for SEO data structures (e.g., `MetaTagsDTO`, `JsonLdSchemaDTO`).
*   Core logic for schema generation, resolving redirects, and generating in-memory sitemaps.
*   Optional rendering helpers to convert DTOs into plain HTML/XML strings.
*   Admin services and DTOs for overriding SEO metadata and managing redirects.

**What it does NOT provide:**
*   It does **not** handle HTTP requests or responses.
*   It does **not** provide framework routing, controllers, or middlewares.
*   It does **not** couple to any specific templating engine (like Twig or Blade).
*   It does **not** enforce ORM patterns. The Host supplies PDO; persistence uses package-provided PDO repositories and shipped schemas.

**Host Application Responsibility:**
The host application is strictly responsible for managing all HTTP interactions (requests, responses, controllers, routes) and utilizing preferred template engines. It implements `HostUrlGeneratorInterface` only when the library should build canonical and redirect target URLs from your entities, and a transport interface only when it uses the Search Console or Merchant Center services. You integrate the SEO library by using its builders and renderers within your existing architecture to get the SEO output, and then you send that output in your own responses.

## Which class do I start with?

For the head of a page, choose one of these. All of them give the same kind of HTML:

| Your page | Start with |
| --- | --- |
| Any page. You have its title, URL, and image. | [`FluentSeoBuilder`](usage/page-head.md#fluentseobuilder) |
| A common page, such as a product, a category, an article, or a business. You have its record as an array, and want the JSON-LD written for you. | [A page preset](usage/page-presets.md#page-presets) |
| A page whose title and description your team edits in the database. | [`SeoPageRenderService`](usage/service-setup.md) |
| A page whose values you already hold in a `MetaTagsDTO`. | [`SeoHeadHtmlRenderer`](usage/page-head.md#render-a-metatagsdto) |

Start with `FluentSeoBuilder` when you are not sure. You can add any JSON-LD builder to it with `schema()`.

## Capability decision map

Each topic has its own page. Use this map to find the smallest API surface for the
task. The links lead to a runnable example or the page that explains the returned data. The
[canonical Package Reference](../../SEO_PACKAGE_REFERENCE.md) remains the
package-level contract; this guide is practical usage guidance.

| If you need to… | Start here | Runnable example |
| --- | --- | --- |
| render a complete HTML `<head>` | [Basic head rendering](usage/page-head.md#render-a-metatagsdto) | [`basic-head-render.php`](../../examples/basic-head-render.php) |
| keep metadata as reusable DTO data or render separate head sections | [Rendered output DTO](usage/page-head.md#render-separate-sections) | [`basic-head-render.php`](../../examples/basic-head-render.php) |
| build metadata fluently | [Fluent builder](usage/page-head.md#fluentseobuilder) | [`observable-output-showcase.php`](../../examples/observable-output-showcase.php) |
| resolve defaults, SEO overrides, and a Host-generated canonical | [Meta generation](usage/metadata-overrides.md) | [`seo-override-meta-generation.php`](../../examples/seo-override-meta-generation.php) |
| generate JSON-LD or Product/Offer/variant structures | [JSON-LD](usage/json-ld.md), [advanced product data](usage/product-data.md) | [`jsonld-builders.php`](../../examples/jsonld-builders.php), [`advanced-product-structured-data.php`](../../examples/advanced-product-structured-data.php) |
| adapt optional Spatie schema objects | [Spatie adapter](usage/json-ld.md#optional-spatie-schema-adapter) | [`schema-output.php`](../../examples/schema-output.php) |
| render sitemap URL-set XML with extensions | [Sitemap URL-set](usage/sitemaps.md#sitemap-xml) | [`sitemap-output.php`](../../examples/sitemap-output.php) |
| render sitemap index XML | [Sitemap index](usage/sitemaps.md#sitemap-index-xml) | [`sitemap-output.php`](../../examples/sitemap-output.php) |
| generate sitemaps as DTO results | [Sitemap generator](usage/sitemaps.md#sitemapgeneratorservice) | [`sitemap-output.php`](../../examples/sitemap-output.php) |
| produce `robots.txt` or a robots meta directive | [Robots output](usage/robots.md#robotstxt), [robots meta](usage/robots.md#meta-robots-directives) | [`robots-output.php`](../../examples/robots-output.php), [`meta-robots-canonical.php`](../../examples/meta-robots-canonical.php) |
| build canonical URLs | [Canonical and hreflang](usage/canonical-and-hreflang.md) | [`meta-robots-canonical.php`](../../examples/meta-robots-canonical.php) |
| compose hreflang links | [Hreflang generation](usage/canonical-and-hreflang.md) | [`hreflang-generation.php`](../../examples/hreflang-generation.php) |
| render Open Graph and Twitter-compatible tags | [Social metadata](usage/social-metadata.md) | [`social-builders.php`](../../examples/social-builders.php) |
| compose common page metadata and schemas | [Page presets](usage/page-presets.md#page-presets) | [`seo-page-presets.php`](../../examples/seo-page-presets.php) |
| compose one page payload and then render it | [Page rendering](usage/page-presets.md#page-rendering) | [`seo-page-render.php`](../../examples/seo-page-render.php) |
| save SEO titles or redirects in the database | [Service setup](usage/service-setup.md) | [`pdo-persistence-wiring.php`](../../examples/pdo-persistence-wiring.php) |
| manage or resolve redirects and SEO overrides | [Admin-domain utilities](usage/redirects-and-admin.md) | [`redirect-management.php`](../../examples/redirect-management.php), [`seo-override-meta-generation.php`](../../examples/seo-override-meta-generation.php) |
| build search-result or social preview data | [Admin previews](usage/redirects-and-admin.md#admin-previews) | [`admin-previews.php`](../../examples/admin-previews.php) |
| import or export package metadata | [Metadata import/export](usage/redirects-and-admin.md#metadata-importexport) | [`import-export.php`](../../examples/import-export.php) |
| validate, score, or report on metadata | [Validation](usage/validation.md) | [`seo-validation.php`](../../examples/seo-validation.php), [`product-seo-audit.php`](../../examples/product-seo-audit.php) |
| run protocol/provider companion diagnostics | [Companion diagnostics](usage/protocol-and-provider-checks.md) | [`protocol-provider-diagnostics.php`](../../examples/protocol-provider-diagnostics.php) |
| map Search Console inspection evidence | [Search Console](usage/search-console.md) | [`search-console-response-mapping.php`](../../examples/search-console-response-mapping.php) |
| map Merchant Center product diagnostics | [Merchant Center](usage/merchant-center.md) | [`merchant-center-diagnostics.php`](../../examples/merchant-center-diagnostics.php) |

To place the output in plain PHP, Slim, or Laravel, see
[Templates and frameworks](usage/templates-and-frameworks.md).

The examples are self-contained illustrations. Samples returned from provider
fixtures in these pages demonstrate mapping shape only; they are not live provider
responses or evidence about a real site/account.

Each walkthrough identifies the consumer input and public call, shows an
observed result, and states the package guarantee, boundary/Host next step,
and representative failure or diagnostic behavior when that affects fit.

## Common Mistakes

| Mistake | What happens | Do this |
| --- | --- | --- |
| Escaping the rendered head again in the template | The page shows the tags as text. | The output is already escaped. Print it as it is: `{!! $seoHtml !!}` in Blade, `{{ seoHtml\|raw }}` in Twig, `<?= $seoHtml ?>` in PHP. |
| Passing escaped text, such as `Tom &amp; Jerry` | The title shows `&amp;`. | Pass plain text. The package escapes it. |
| Passing a path to `canonical()` | It throws `SeoInvalidArgumentException`. | Pass an absolute URL, or join the parts with [`CanonicalUrlBuilder`](usage/canonical-and-hreflang.md). |
| Writing a second `<title>` or description in the template | Search engines read two values. | Let the package write them, and remove the ones of the template. |
| Sending a sitemap or `robots.txt` without its content type | Crawlers may not read the file. | Send `Content-Type: application/xml` for a sitemap and `text/plain` for `robots.txt`. The package returns only the string. |
| Blocking a page in `robots.txt` to remove it from search results | A crawler that cannot open the page never reads its `noindex`. | Allow the page, and set `noindex` in its [robots meta tag](usage/robots.md#meta-robots-directives). |
| Reading "valid" as "ranks" or "gets a rich result" | The checks cover the data only. | Test the live page in the tools of the search engine too. |
| Using `SpatieSchemaAdapter` without the package | The adapter has no Spatie objects to convert. | Install `spatie/schema-org`. It is optional. |
