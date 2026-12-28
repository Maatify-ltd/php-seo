# Maatify SEO Library Engineering Handbook

This directory is the current, maintained Maatify SEO Library Engineering
Handbook. Its documents provide narrower maintained architecture and service
guidance for current package contracts.

The root [SEO_PACKAGE_REFERENCE.md](../../../SEO_PACKAGE_REFERENCE.md) remains
the canonical package-level contract. This handbook adds detail without
replacing or competing with that reference.

Historical implementation and execution evidence lives in Git and GitHub
history—commits, pull requests, tags, and releases—not in historical
documentation directories in the current tree.

The [current roadmap](https://github.com/Maatify-ltd/php-seo/blob/main/docs/roadmap/ROADMAP.md) and active proposals are planning
material. They do not override executable truth or current package contracts.

Host/application-specific SEO architecture is outside this package handbook
unless represented by an explicit current package contract. This includes
routing structure, product lifecycle, HTTP status decisions,
internal-linking strategy, and site-specific multilingual URL policy.

The Host owns entity URLs and slug lifecycle, including generation,
normalization, uniqueness, history, and old-slug lookup. SEO does not require a
Slug library; a Host-provided slug may be supplied only as input to its
`HostUrlGeneratorInterface`. Any integration with a separate Slug library
belongs to the Host or an adapter.

Use the [official documentation index](../../README.md) to see the complete
authority hierarchy.

## Contents

The Package Reference is the canonical inventory of current package contracts.
This map points to the most useful maintained entry point for each architecture
area without repeating that inventory.

| Area | Current entry point |
| --- | --- |
| Package authority and public contract | [SEO_PACKAGE_REFERENCE.md](../../../SEO_PACKAGE_REFERENCE.md) |
| Metadata generation and override semantics | [MetaGeneratorService Contract](META_GENERATOR_SERVICE_CONTRACT.md), [Metadata with SEO Overrides](../../guides/usage/metadata-overrides.md) |
| HTML head rendering and social metadata | [Page Head](../../guides/usage/page-head.md), [Social Metadata](../../guides/usage/social-metadata.md), [Integration Guide](../../guides/INTEGRATION_GUIDE.md) |
| Canonical URLs and hreflang | [Canonical URLs and Hreflang](../../guides/usage/canonical-and-hreflang.md), [SEO_PACKAGE_REFERENCE.md](../../../SEO_PACKAGE_REFERENCE.md) |
| Robots and sitemaps | [Robots](../../guides/usage/robots.md), [Sitemaps](../../guides/usage/sitemaps.md), [Integration Guide](../../guides/INTEGRATION_GUIDE.md) |
| Structured data and JSON-LD | [Structured Data Architecture](STRUCTURED_DATA_ARCHITECTURE.md), [JSON-LD](../../guides/usage/json-ld.md), [Product Data](../../guides/usage/product-data.md) |
| Core validation and companion profiles | [Validation](../../guides/usage/validation.md), [Protocol and Provider Checks](../../guides/usage/protocol-and-provider-checks.md), [SEO_PACKAGE_REFERENCE.md](../../../SEO_PACKAGE_REFERENCE.md) |
| Redirects and SEO overrides | [Integration Guide](../../guides/INTEGRATION_GUIDE.md), [SEO_PACKAGE_REFERENCE.md](../../../SEO_PACKAGE_REFERENCE.md) |
| Persistence and package-owned schemas | [Integration Guide](../../guides/INTEGRATION_GUIDE.md), [SEO_PACKAGE_REFERENCE.md](../../../SEO_PACKAGE_REFERENCE.md) |
| Admin previews, operations, and import/export | [Redirects and Admin Tools](../../guides/usage/redirects-and-admin.md), [Integration Guide](../../guides/INTEGRATION_GUIDE.md) |
| Page presets and page rendering | [Page Presets](../../guides/usage/page-presets.md), [Integration Guide](../../guides/INTEGRATION_GUIDE.md) |
| Search Console | [Search Console](../../guides/usage/search-console.md), [Integration Guide](../../guides/INTEGRATION_GUIDE.md) |
| Merchant Center | [Merchant Center](../../guides/usage/merchant-center.md), [Integration Guide](../../guides/INTEGRATION_GUIDE.md) |
| Bing Webmaster | [Bing Webmaster reports](../../guides/usage/bing-webmaster.md), [Integration Guide](../../guides/INTEGRATION_GUIDE.md) |
| IndexNow | [IndexNow](../../guides/usage/index-now.md), [Integration Guide](../../guides/INTEGRATION_GUIDE.md) |
| CI and local verification | [CI operations](https://github.com/Maatify-ltd/php-seo/blob/main/docs/CI.md) |
| Future roadmap and active proposals | [Roadmap](https://github.com/Maatify-ltd/php-seo/blob/main/docs/roadmap/ROADMAP.md), [Optional Admin SEO Control Layer RFC](https://github.com/Maatify-ltd/php-seo/blob/main/docs/proposals/OPTIONAL_ADMIN_SEO_CONTROL_LAYER_RFC.md) |
