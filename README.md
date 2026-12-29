<div align="center">

# Maatify SEO Library

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://www.maatify.dev/company-profile/maatify_logo_white.svg">
  <source media="(prefers-color-scheme: light)" srcset="https://www.maatify.dev/company-profile/maatify_logo_dark.svg">
  <img alt="Maatify.dev" src="https://www.maatify.dev/company-profile/maatify_logo_dark.svg">
</picture>

[![Status](https://img.shields.io/badge/Status-Release%20Candidate-orange)](CHANGELOG.md)
[![Version](https://img.shields.io/badge/Target-1.0.0--rc.3-blue)](https://packagist.org/packages/maatify/php-seo)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-8892BF)](composer.json)
[![License](https://img.shields.io/badge/License-Proprietary-green)](LICENSE)
[![PHPStan](https://img.shields.io/badge/PHPStan-Level%20Max-4E8CAE)](https://github.com/Maatify-ltd/php-seo/blob/main/docs/CI.md)

[![Packagist](https://img.shields.io/badge/Packagist-maatify%2Fphp--seo-F28D1A)](https://packagist.org/packages/maatify/php-seo)
[![Monthly Downloads](https://img.shields.io/packagist/dm/maatify/php-seo)](https://packagist.org/packages/maatify/php-seo)
[![Total Downloads](https://img.shields.io/packagist/dt/maatify/php-seo)](https://packagist.org/packages/maatify/php-seo)
[![Maatify Ecosystem](https://img.shields.io/badge/Maatify-Ecosystem-blueviolet)](https://github.com/Maatify-ltd)

SEO tools for any PHP application: page metadata, social tags, JSON-LD, sitemaps, robots.txt, redirects, and validation.

[Usage guide](docs/guides/USAGE_GUIDE.md) · [Examples](examples/) · [Package reference](SEO_PACKAGE_REFERENCE.md) · [Changelog](CHANGELOG.md) · [Security](SECURITY.md) · [Contributing](CONTRIBUTING.md)

</div>

---

You describe a page in PHP, and the library returns the finished HTML, JSON-LD, or XML as a string. It works with any framework, or without one.

## Installation

This package is proprietary. Before you use it, [ask for the free license](#license).

This page describes the Release Candidate `v1.0.0-rc.3`. There is no stable release yet, so the command needs the exact version:

```bash
composer require maatify/php-seo:1.0.0-rc.3
```

The command works only after `v1.0.0-rc.3` is published on Packagist. Publication state at qualification: unpublished.

Published state at qualification: `v1.0.0-rc.2`. It has the MIT License, so it needs no authorization. The proprietary license applies to `v1.0.0-rc.3` and to later versions. `v1.0.0-rc.2` has other class names and lacks some features, so the example below does not run on it. With that version, use its [own documentation](https://github.com/Maatify-ltd/php-seo/tree/v1.0.0-rc.2).

## Quick Usage

Write the page data once. The library fills the social tags from it:

```php
<?php
require __DIR__ . '/vendor/autoload.php';

use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

$product = (new ProductJsonLdBuilder())
    ->setName('Blue Shirt')
    ->setImage('https://example.com/images/blue-shirt.jpg')
    ->setOffers(
        (new OfferJsonLdBuilder())
            ->setPrice('19.99')
            ->setPriceCurrency('USD')
            ->setAvailability(ItemAvailabilityEnum::InStock),
    );

echo (new FluentSeoBuilder())
    ->title('Blue Shirt')
    ->description('A light cotton shirt for summer.')
    ->canonical('https://example.com/products/blue-shirt')
    ->openGraphImage('https://example.com/images/blue-shirt.jpg')
    ->schema($product)
    ->render();
```

Place the result inside `<head>`:

```html
<title>Blue Shirt</title>
<meta name="description" content="A light cotton shirt for summer.">
<link rel="canonical" href="https://example.com/products/blue-shirt">
<meta name="robots" content="index,follow">
<meta property="og:title" content="Blue Shirt">
<meta property="og:description" content="A light cotton shirt for summer.">
<meta property="og:type" content="website">
<meta property="og:url" content="https://example.com/products/blue-shirt">
<meta property="og:image" content="https://example.com/images/blue-shirt.jpg">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="Blue Shirt">
<meta name="twitter:description" content="A light cotton shirt for summer.">
<meta name="twitter:image" content="https://example.com/images/blue-shirt.jpg">
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Blue Shirt","image":"https://example.com/images/blue-shirt.jpg","offers":{"@type":"Offer","price":"19.99","priceCurrency":"USD","availability":"https://schema.org/InStock"}}</script>
```

A path such as `canonical('/products/blue-shirt')` throws `SeoInvalidArgumentException`, because a canonical URL must be absolute.

For your next task, open the [usage guide](docs/guides/USAGE_GUIDE.md#capability-decision-map). It lists every task with its explanation and a runnable file in [`examples/`](examples/). From your project, run an example like this:

```bash
php vendor/maatify/php-seo/examples/basic-head-render.php
```

## Key Features

- **Page head:** title, description, canonical, robots, hreflang, Open Graph, and Twitter Card tags.
- **Facebook:** sharing tags, and the product tags of a Facebook catalog. See the [Facebook guide](docs/guides/usage/facebook.md).
- **Link previews:** the tags for WhatsApp, X, LinkedIn, and Telegram. See [Link previews](docs/guides/usage/link-previews.md).
- **Bing and Copilot:** the Bing tags, and the rules for AI answers and AI training. See the [Bing guide](docs/guides/usage/bing.md).
- **AI crawlers:** stay in the answers of ChatGPT, Claude, and others, but not in their training. See [AI crawlers](docs/guides/usage/ai-crawlers.md).
- **Pinterest:** the tags of product and article Pins. See [Pinterest](docs/guides/usage/pinterest.md).
- **Yandex, Seznam, and Baidu:** their own robots rules, and what they read differently. See [the guide](docs/guides/usage/regional-search-engines.md).
- **JSON-LD:** typed builders for products, articles, events, organizations, recipes, and other Schema.org types.
- **Sitemaps and robots.txt:** URL sets, indexes, images, videos, news, and crawler rules.
- **Validation:** issues, scores, and reports for your metadata, plus separate checks for Google and protocol rules.
- **Redirects and SEO overrides:** stored in the package's own tables through PDO.
- **Search engine services (optional):** typed results from Search Console, Merchant Center, and Bing Webmaster responses, and IndexNow requests for changed pages.
- **Spatie (optional):** use `spatie/schema-org` objects in the output.

## Requirements

- PHP `^8.4` with `ext-ctype`, `ext-filter`, `ext-json`, `ext-pdo`, and `ext-xmlwriter`
- `maatify/exceptions ^1.0` and `maatify/php-persistence ^1.0`, which Composer installs for you. The second one needs `ext-pdo_mysql`.
- A MySQL-compatible database, only for redirects and SEO overrides. CI tests MySQL `8.4.11`; this is not a declared minimum version.

## Public Runtime API

These are the main entry points. The [Package Reference](SEO_PACKAGE_REFERENCE.md) has the complete list and the contract of each capability.

| Task | Entry point in `Maatify\Seo` |
| --- | --- |
| Head tags of one page | `Page\Builder\FluentSeoBuilder` |
| Ready-made pages, such as a product or an article | `Page\Factory\SeoPagePresetFactory` |
| JSON-LD | the builders in `JsonLd\Builder` |
| Sitemap XML | `Sitemap\Mapper\SitemapXmlStringRenderer`, `Sitemap\Mapper\SitemapIndexXmlStringRenderer` |
| robots.txt | `Robots\Mapper\RobotsTxtRenderer` |
| Validation | `Validation\Service\SeoMetaValidator` |
| Redirects | `Redirect\Service\RedirectManagerService` |
| Metadata with saved SEO overrides | `Metadata\Service\MetaGeneratorService` |

Every exception of the package implements `Maatify\Seo\Exception\SeoExceptionInterface`. It does not cover errors from outside the package, such as a `PDOException`, an exception of `maatify/php-persistence`, or an exception of your transport.

## What Your Application Does

- **HTTP:** your application owns routes, responses, and the place of the output in its templates.
- **URLs and slugs:** the Host owns entity URLs and the full slug lifecycle: generation, normalization, uniqueness, current values, history, and old-slug lookup. SEO does not require a Slug library; it can receive an optional Host-provided slug only as an input to `HostUrlGeneratorInterface`.
- **Database:** The host supplies PDO and connection configuration; the package ships concrete PDO repositories and its own schemas.
- **Requests to Google, Bing, and IndexNow:** your application sends them and keeps the credentials and keys. The package checks the request and maps the response.

## Limits

- Validation of JSON-LD is scoped. It does not establish complete Schema.org validation or Google Rich Results or Merchant eligibility.
- Sitemap generation checks each value, and some limits of Google, such as the length of a video. The other rules of Google for images, videos, and news are [separate checks](docs/guides/usage/protocol-and-provider-checks.md).
- The Twitter Card tags were not checked against the documentation of X.

## Documentation

- [Usage guide](docs/guides/USAGE_GUIDE.md): every task, with an example and its output
- [Examples](examples/): complete files that you can run
- [Integration guide](docs/guides/INTEGRATION_GUIDE.md): database tables, admin operations, errors, and Google transports
- [Package reference](SEO_PACKAGE_REFERENCE.md): the canonical contract and the complete API list
- [Upgrade guide](docs/guides/UPGRADE_FROM_RC2.md) from `v1.0.0-rc.2`, with the [new namespaces](docs/guides/NAMESPACE_MIGRATION.md), and the [changelog](CHANGELOG.md)
- [Documentation index](docs/README.md): everything else, such as [CI operations](https://github.com/Maatify-ltd/php-seo/blob/main/docs/CI.md) and the [engineering handbook](docs/SEO/library/README.md)
- [Security policy](SECURITY.md) and [contributing guide](CONTRIBUTING.md)

## Quality Status

The repository configures these verification gates:

- Standalone test matrix on PHP 8.4, 8.5, and 8.6.
- PHPStan level max over `src`, `tests`, `examples`, `consumer-harness`, and `scripts`.
- PHP syntax check of all PHP files, and formatting and whitespace checks of the changes.
- Strict Composer validation, platform requirement checks, compatible dependency resolution, Composer security and abandoned-package audit, and lowest dependencies on PHP 8.4.
- Real MySQL persistence Integration, including PHP 8.4/current dependencies, PHP 8.6/current dependencies, and PHP 8.4/lowest dependencies.
- Consumer Verification Harness on PHP 8.4 and PHP 8.6.
- Package archive check, with the documents of a prepared version.
- GitHub Actions workflow lint and the terminal required check, `CI Gate`.

These are configured checks. Their presence does not establish that a particular CI run passed, or that the package is eligible for Stable release.

## License

This package is proprietary. Obtain written authorization before use by
requesting a free license from [support@maatify.dev](mailto:support@maatify.dev).
Include your organization name, if applicable, and an email address for the person who should
receive security advisories and critical update notices. Maatify Ltd. uses those
details to administer licenses and send those notices. See [LICENSE](LICENSE)
for the terms.

## 👤 Author

Engineered by **Mohamed Abdulalim** ([@megyptm](https://github.com/megyptm))<br>
Backend Lead & Technical Architect<br>
[https://www.maatify.dev](https://www.maatify.dev)

---

<div align="center">

[Built with ❤️ by Maatify.dev — Unified Ecosystem for Modern PHP Libraries](https://www.maatify.dev)

</div>
