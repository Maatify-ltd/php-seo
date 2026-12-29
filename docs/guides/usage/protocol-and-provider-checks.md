# Protocol and Provider Checks

[Back to the usage guide](../USAGE_GUIDE.md)

`SeoMetaValidator` handles the package's generic metadata and scoped structured-data checks. Protocol and provider-profile checks are separate calls that return `SeoCompanionValidationResultDTO`; they do not silently change the generic result or score. `SeoMetaValidator::validateWithCompanion()` does not run every profile validator, so select the profiles that match the input and evidence you have.

| Concern | Current profile entry points |
| --- | --- |
| Robots | `Rfc9309RobotsValidator`, `GoogleRobotsTxtValidator`, `GoogleRobotsMetaValidator` |
| Sitemap | `SitemapProtocolValidator`, `GoogleSitemapValidator`, `GoogleImageSitemapValidator`, `GoogleVideoSitemapValidator`, `GoogleNewsSitemapValidator` |
| Canonical and hreflang | `GoogleCanonicalValidator`, `GoogleHreflangClusterValidator` |
| Open Graph | `OpenGraphProtocolValidator` |

Use the matching raw-input or cluster DTO for each profile. Results identify their diagnostic origin/profile and remain distinct from core validation and scoring. These checks are scoped protocol/profile diagnostics; they do not imply remote inspection, complete standards-registry membership, or provider eligibility.

[`protocol-provider-diagnostics.php`](../../../examples/protocol-provider-diagnostics.php)
runs representative checks and prints each diagnostic's `code`, `severity`,
`origin`, `profile`, `field`, and `evidence_state`. These exact candidate inputs
and selected validator calls are used by that example:

```php
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\RobotsMetaValidationInputDTO;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapImageValidationInputDTO;
use Maatify\Seo\Validation\DTO\SitemapValidationDocumentDTO;
use Maatify\Seo\Validation\DTO\SitemapUrlValidationInputDTO;
use Maatify\Seo\Validation\Service\GoogleCanonicalValidator;
use Maatify\Seo\Validation\Service\GoogleRobotsMetaValidator;
use Maatify\Seo\Validation\Service\GoogleRobotsTxtValidator;
use Maatify\Seo\Validation\Service\GoogleSitemapValidator;
use Maatify\Seo\Validation\Service\OpenGraphProtocolValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;

$context = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'unknown',
    'google_sitemap.host_verification' => 'unknown',
]);
$recognizedContext = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'recognized',
]);
$unrecognizedContext = new SeoValidationContextDTO([
    'robots_meta.unavailable_after_recognizability' => 'unrecognized',
]);
$robotsInput = new RobotsTxtValidationInputDTO("User-agent: *\nDisallow: *\nCrawl-delay: 2\n");
$robotsMetaInput = new RobotsMetaValidationInputDTO(['unavailable_after:31-Dec-2030 23:59:59 GMT']);
$sitemapDocument = new SitemapValidationDocumentDTO('urlset', [
    new SitemapUrlValidationInputDTO(
        loc: 'https://example.com/guides/seo',
        images: [new SitemapImageValidationInputDTO(loc: 'https://cdn.example.com/images/seo.png')],
    ),
]);

$results = [
    'rfc9309_robots' => (new Rfc9309RobotsValidator())->validate($robotsInput, $context),
    'google_robots_txt' => (new GoogleRobotsTxtValidator())->validate($robotsInput, $context),
    'google_robots_meta_recognized' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $recognizedContext),
    'google_robots_meta_unrecognized' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $unrecognizedContext),
    'google_robots_meta_unknown' => (new GoogleRobotsMetaValidator())->validate($robotsMetaInput, $context),
    'google_sitemap' => (new GoogleSitemapValidator())->validate($sitemapDocument, $context),
    'google_canonical' => (new GoogleCanonicalValidator())->validate('/guides/seo', $context),
    'open_graph' => (new OpenGraphProtocolValidator())->validate([
        'openGraph' => ['title' => 'SEO guide'],
    ], context: $context),
];
```

The table is a selection of those results; the same example
also executes sitemap-protocol, image, news, and video sitemap, and hreflang checks, omitted
from this compact view:

| Input/profile | Returned diagnostic |
| --- | --- |
| RFC 9309 robots, `Disallow: *` | `robots_rfc9309_leading_wildcard_compatibility` / warning / protocol / `rfc9309` |
| Google robots, same raw text | `robots_google_present_path_leading_slash` / warning / provider / `google` |
| `unavailable_after` evidence `recognized` | `robots_meta_unavailable_after_recognizability` / info / evidence state `recognized` |
| `unavailable_after` evidence `unrecognized` | same diagnostic / warning / evidence state `unrecognized` |
| `unavailable_after` evidence `unknown` | same diagnostic / info / evidence state `unknown` |
| Google sitemap host evidence `unknown` | `google_sitemap_host_context` / info / evidence state `unknown` |
| Relative canonical candidate | `canonical_relative_provider_best_practice` / warning |
| Canonical such as `ftp://x/a`, `mailto:a@b.c`, or `https:/example.com`, or with an invalid host or a raw space | `canonical_invalid_url` / warning |
| Canonical with a fragment, such as `https://example.com/a#top` | `canonical_fragment_provider_best_practice` / warning |
| Open Graph with title only | warnings for missing `og:description`, `og:image`, `og:type`, and `og:url` |

An `openGraph` or `og` array or object, or any of `openGraphTitle`,
`openGraphDescription`, `openGraphImage`, `openGraphType`, and `openGraphUrl`,
starts the Open Graph checks. They then report the missing title, description,
image, type, and URL.

A relative `og:url` or `og:image`, one that is not HTTP or HTTPS, or one that is
not valid, such as one with a raw space, gives `invalid_og_url` or
`invalid_og_image` / warning. The Open Graph protocol defines a URL as a valid URL
that uses `http://` or `https://`.

Each robots.txt validator stops after 1,000 line diagnostics and adds
`robots_google_diagnostics_limit_reached` or
`robots_rfc9309_diagnostics_limit_reached` / info when lines were left unchecked.
Its message names the first unchecked line. The RFC check also adds it when a file has too many groups
or rules to [compare them](robots.md#robots-validation-profiles). The result is then incomplete: the
other lines can hold errors, even when the list has only warnings.

`SeoMetaValidator` also reports these values as warnings, and they lower the score. The package does not open the image, and does
not check the size and type of the images of `openGraphTags()` or the other images of a product:

| Code | Value |
| --- | --- |
| `og_image_svg`, `twitter_image_svg` | An SVG file, which sharing apps may not show |
| `og_image_too_small` | An Open Graph image whose given width is under 300 pixels, or whose given height is under 200 |
| `invalid_og_locale` | A locale that is not a language and a country, such as `ar-EG` in place of `ar_EG` |
| `invalid_twitter_card` | A card other than `summary`, `summary_large_image`, `app`, or `player` |

An Open Graph image without alt text gives `missing_og_image_alt` / info. Only
`OpenGraphProtocolValidator` and `SeoMetaValidator::validateWithCompanion()` return
it, not `SeoMetaValidator::validate()`, and it does not change the score. Give the
alt text as `['url' => …, 'alt' => …]`, `og:image:alt`, or `openGraphImageAlt`.
The last two describe one image, so several images need the first form.
In a `MetaTagsDTO`, set `openGraphImageAlt`. In `FluentSeoBuilder`, call
`openGraphImageAlt()`. In a page preset, pass the `imageAlt` option. It describes the sharing image.
For the images of a product, pass `['url' => …, 'alt' => …]` in its `image` key. This check reads only the sharing image, not the
other images of a product or those of `openGraphTags()`. In `OpenGraphBuilder`, pass a `SocialImage` with `alt`.

`GoogleRobotsMetaValidator` also checks each directive and their combination:

| Directives | Returned diagnostic |
| --- | --- |
| A rule that Google does not document | `robots_meta_unknown_rule` / warning |
| `max-snippet`, `max-video-preview`, or `max-image-preview` without a value that Google accepts | `robots_meta_invalid_value` / warning |
| Rules that conflict, such as `index` with `noindex`, or two different `max-snippet` values | `robots_meta_conflicting_rules` / warning |
| A rule that Google does not use, such as `noarchive` or `ai-grounding:disallow` | `robots_meta_rule_unused_by_google` / info |
| `indexifembedded` without `noindex` | `robots_meta_indexifembedded_without_noindex` / warning |
| `unavailable_after` without a value | `robots_meta_unavailable_after_missing` / warning |

Pass one rule per directive. `noindex, nofollow` in one directive gives
`robots_meta_unknown_rule`. Text after the colon of a rule with a value is read as
part of that value, so `unavailable_after: 2030-01-01, noindex` does not count as
`noindex`. It gives `robots_meta_rule_inside_unavailable_after` / warning.

`RobotsMetaValidationInputDTO` also accepts `canonicalUrl` and `pageUrl`. With
both, `noindex` and a canonical URL of another page on the same host give
`robots_meta_noindex_with_other_canonical` / warning, because Google does not
recommend `noindex` as a way to choose the canonical page within one site. A
canonical URL on another host, including a subdomain, gives no warning. Only
absolute URLs are compared. Equivalent spellings of one URL count as the same page:
a different case of the scheme or host, a default port, `.` and `..` segments,
percent-encoding, and user data before the host. A different scheme, trailing slash, query, or fragment does not.

Evidence is supplied by the caller, not discovered by these validators. For
`unavailable_after_recognizability`, allowed values are `recognized`,
`unrecognized`, and `unknown`; `unknown` means evidence is missing and is an
informational diagnostic, not an invented pass or failure. The sitemap sample
has no `SitemapProtocolValidator` diagnostics for its selected candidate; the
Google profile still reports that host verification evidence is unknown. A
profile result is limited to that input and the defined checks for that profile.

The package exposes Google image, video, and news sitemap diagnostics through
`GoogleImageSitemapValidator`, `GoogleVideoSitemapValidator`, and
`GoogleNewsSitemapValidator`. The runnable sample includes all three profiles;
the complete entry-point matrix is listed above. Supply the matching candidate
DTOs and evidence for each one.

To check that news articles are at most two days old, pass the current time as
evidence, for example `'google_news.reference_time' => date(DATE_ATOM)`. The
validators do not read the clock. The result is the evidence state of
`google_news_freshness_evidence`: `within_window`, `outside_window` / warning, or
`unknown`. It is `unknown` without the reference time, for a missing or invalid
date, and for a date in the future. A date without a time covers the day in every
time zone: it is in the future only before the day starts anywhere, and
`outside_window` only when the day is too old everywhere. `google_news.freshness`
evidence for one article takes precedence, unless it is `unknown`; then the
validator uses the reference time.
