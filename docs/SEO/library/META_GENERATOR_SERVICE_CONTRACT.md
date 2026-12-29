# MetaGeneratorService Contract

## Status and Authority

This document records the current maintained contract of `MetaGeneratorService`. The root [SEO_PACKAGE_REFERENCE.md](../../../SEO_PACKAGE_REFERENCE.md) remains the canonical package-level contract; this document defines the narrower normative service semantics for metadata defaults, active overrides, canonical selection, and `MetaTagsDTO` output.

The current runtime source and maintained tests are executable evidence for this contract. Historical implementation phases describe how the package arrived at its current behavior; they are not current documentation authority.

## Defaults

In this document, a text is blank when it is empty or holds only spaces, also Unicode spaces such as a no-break space.

- `defaultTitle` is processed with PHP `trim()`. The trimmed value is the fallback title. `GenerateMetaTagsCommand` remains responsible for rejecting a blank default title; this contract adds no validation.
- If `defaultDescription` is `null`, the resulting fallback description is `null`. Otherwise PHP `trim()` is applied; a blank text becomes `null`, and every other result is the trimmed value.
- `robots` is processed with PHP `trim()` only inside `MetaGeneratorService`. No additional normalization is performed.

## Override Semantics

Active overrides are applied independently for each field:

- For `metaTitle`, `null` or a blank value means no title override. The default title remains. A non-blank value is trimmed and replaces the default title.
- For `metaDescription`, `null` or a blank value means no description override. The default description remains. A non-blank value is trimmed and replaces the default description.
- A blank override value does not clear or erase its corresponding default.
- `SeoNotFoundException` from active override lookup means there is no applicable override; the defaults remain in use.
- Any other exception from active override lookup is not swallowed and propagates to the caller.

## Canonical Precedence

The canonical value is selected in this order:

1. A non-blank explicit `GenerateMetaTagsCommand::$canonicalUrl`.
2. The non-blank value returned by `HostUrlGeneratorInterface::generateEntityUrl(...)`, when a host URL generator is supplied.
3. `null`, when neither gives a value.

The explicit canonical loses spaces at its ends, also Unicode spaces, a zero width space, a word joiner, and a byte order mark. A blank trimmed value is absent; a non-blank value is returned trimmed. When a non-blank explicit canonical exists, the host URL generator is not called. `RenderSeoPageCommand` is stricter: it throws for a blank canonical, so pass `null`.

The host owns the URL returned by `generateEntityUrl(...)`. It loses the same characters at its ends, and a blank value gives `null`.

The selected canonical must be a valid absolute HTTP or HTTPS URL, as in `FluentSeoBuilder::canonical()`, because it is also the `og:url`. For any other non-blank value, `generate()` throws `SeoInvalidArgumentException` with `SeoErrorCode::INVALID_URL`. The message names `canonicalUrl` or `generateEntityUrl`. An invalid explicit canonical does not fall back to the host URL.

Internal execution order is not part of the public contract, except for the observable short-circuit that prevents a host URL generator call when a non-blank explicit canonical is present.

## Social-Field Copying

Once the final values are resolved, `MetaGeneratorService` populates `MetaTagsDTO` as follows. `social` is the optional `GenerateMetaTagsCommand::$social`; without it, every `social` value, and `twitterCard`, is `null`:

| `MetaTagsDTO` field | Value |
| --- | --- |
| `title` | final title |
| `description` | final description |
| `canonicalUrl` | final canonical |
| `robots` | trimmed robots value |
| `openGraphTitle` | final title |
| `openGraphDescription` | final description |
| `openGraphUrl` | final canonical |
| `twitterTitle` | final title |
| `twitterDescription` | final description |
| `openGraphType` | `social.type` |
| `openGraphImage` | `social.imageUrl` |
| `twitterCard` | `social.twitterCard`, or `summary_large_image` with an image and `summary` without one |
| `twitterImage` | `social.imageUrl` |
| `openGraphSiteName` | `social.siteName` |
| `openGraphLocale` | `social.locale` |
| `openGraphImageAlt` | `social.imageAlt`, or `null` without `social.imageUrl` |
| `twitterSite` | `social.twitterSite` |
| `twitterCreator` | `social.twitterCreator` |
| `twitterImageAlt` | `social.imageAlt`, or `null` without `social.imageUrl` |
| `faviconUrl` | `null` |
| `siteVerifications` | an empty list |
| `openGraphImageWidth`, `openGraphImageHeight` | `social.imageWidth`, `social.imageHeight`, or `null` without `social.imageUrl` |
| `openGraphTags` | an empty list |
| `crawlerRobots` | an empty list |

## Public DTO Shape

The serialized keys of `MetaTagsDTO` are:

- `title`
- `description`
- `canonical_url`
- `robots`
- `open_graph_title`
- `open_graph_description`
- `open_graph_url`
- `twitter_title`
- `twitter_description`
- `open_graph_type`
- `open_graph_image`
- `twitter_card`
- `twitter_image`
- `open_graph_site_name`
- `open_graph_locale`
- `open_graph_image_alt`
- `twitter_site`
- `twitter_creator`
- `twitter_image_alt`
- `favicon_url`
- `site_verifications`
- `open_graph_image_width`
- `open_graph_image_height`
- `open_graph_tags`
- `crawler_robots`

## Explicit Non-Goals

This contract does not add:

- Canonical provider rules, such as those of Google.
- Open Graph provider validation or Twitter/X provider validation.
- Scoring or companion diagnostics.
- Network or DNS behavior.
- Repository behavior.
- Override fields for the social values.
- Identifier or slug normalization.
- New exception classes.
