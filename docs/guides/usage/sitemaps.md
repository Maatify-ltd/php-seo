# Sitemaps

[Back to the usage guide](../USAGE_GUIDE.md)

Sitemap XML for pages, images, videos, and news, and the index of several sitemaps.

## Sitemap XML

To easily render sitemap entries to XML strings without modifying core services, the library provides the `SitemapXmlStringRenderer`. It supports rendering basic URLs, alternate hreflang tags for multi-language indexing, Google image sitemap definitions, Google video sitemap definitions, and Google news sitemap definitions.

`renderUrlSet([])` throws `SeoInvalidArgumentException`, because the Sitemap schema requires at least one URL and Search Console reports an empty Sitemap as an error. When a section of the site has no URLs, do not write its Sitemap, and leave it out of the index.

```php
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

$extendedDto = new SitemapUrlDTO(
    loc: 'https://example.com/en/article',
    lastmod: '2026-07-01T10:00:00+00:00',
    changefreq: 'weekly',
    priority: 0.7,
    alternates: [
        new SitemapAlternateUrlDTO('en', 'https://example.com/en/article'),
        new SitemapAlternateUrlDTO('x-default', 'https://example.com/article'),
    ],
    images: [
        new SitemapImageDTO(loc: 'https://cdn.example.com/article.jpg'),
    ],
    videos: [
        new SitemapVideoDTO(
            thumbnailLoc: 'https://cdn.example.com/article-video.jpg',
            title: 'Article video',
            description: 'A representative article video',
            contentLoc: 'https://cdn.example.com/article-video.mp4',
            duration: 120,
            publicationDate: '2026-07-01',
        ),
    ],
    news: [
        new SitemapNewsDTO(
            publicationName: 'Example Daily',
            publicationLanguage: 'en',
            publicationDate: '2026-07-01',
            title: 'Example article',
        ),
    ],
);

$renderer = new SitemapXmlStringRenderer();
echo $renderer->renderUrlEntry($extendedDto);
```

This input is the extended DTO in the runnable
[`sitemap-output.php`](../../../examples/sitemap-output.php) example. The resulting
single URL entry is:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<url xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"><loc>https://example.com/en/article</loc><lastmod>2026-07-01T10:00:00+00:00</lastmod><changefreq>weekly</changefreq><priority>0.7</priority><xhtml:link rel="alternate" hreflang="en" href="https://example.com/en/article"/><xhtml:link rel="alternate" hreflang="x-default" href="https://example.com/article"/><image:image><image:loc>https://cdn.example.com/article.jpg</image:loc></image:image><video:video><video:thumbnail_loc>https://cdn.example.com/article-video.jpg</video:thumbnail_loc><video:title>Article video</video:title><video:description>A representative article video</video:description><video:content_loc>https://cdn.example.com/article-video.mp4</video:content_loc><video:duration>120</video:duration><video:publication_date>2026-07-01</video:publication_date></video:video><news:news><news:publication><news:name>Example Daily</news:name><news:language>en</news:language></news:publication><news:publication_date>2026-07-01</news:publication_date><news:title>Example article</news:title></news:news></url>
```

For a two-entry URL set, the runnable example uses these exact core values:

```php
$urlDto = new SitemapUrlDTO('https://example.com/page-1', '2026-11-01', 'daily', 1.0);
$arrayEntry = [
    'loc' => 'https://example.com/page-2',
    'lastmod' => '2026-11-02',
    'changefreq' => 'weekly',
    'priority' => '0.8',
];

echo $renderer->renderUrlSet([$urlDto, $arrayEntry]);
```

An array has the same keys as the DTO of the entry, and any other key throws `SeoInvalidArgumentException`, so a typo such
as `lastMod` cannot leave a value out:

| Entry | Keys |
|---|---|
| URL | `loc`; optional `lastmod`, `changefreq`, `priority`, `alternates`, `images`, `videos`, `news` |
| `alternates` item | `hreflang`, `url` |
| `images` item | `loc`; optional `title`, `caption`, `geoLocation`, `license` |
| `videos` item | `thumbnailLoc`, `title`, `description`, and `contentLoc` or `playerLoc`; optional: the other parameters of `SitemapVideoDTO` |
| `news` item | `publicationName`, `publicationLanguage`, `publicationDate`, `title`; optional `access`, `genres`, `keywords`, `stockTickers` |
| sitemap of an index | `loc`; optional `lastmod` |

`changefreq` is `always`, `hourly`, `daily`, `weekly`, `monthly`, `yearly`, or `never`. `priority` is from `0.0` to `1.0`, and the output keeps up
to six decimals. Another value throws.

The two-entry URL set above gives:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/page-1</loc><lastmod>2026-11-01</lastmod><changefreq>daily</changefreq><priority>1.0</priority></url><url><loc>https://example.com/page-2</loc><lastmod>2026-11-02</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url></urlset>
```

> **Note:** The `xmlns:xhtml="http://www.w3.org/1999/xhtml"` namespace is dynamically added to the root `<urlset>` (or `<url>` if rendering a single entry) only when `alternates` are present. Similarly, `xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"` is added only when `images` exist, `xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"` is added only when `videos` exist, and `xmlns:news="http://www.google.com/schemas/sitemap-news/0.9"` is added only when `news` exists. They are included together when alternate URLs, images, videos, and news exist together. If none are supplied, the sitemap output remains clean and unchanged.
>
> **URLs:** Every sitemap URL must be an absolute HTTP or HTTPS URL. The renderer leaves out spaces at the ends. In the path, query, and fragment it percent-encodes non-ASCII characters and those that a URL may not hold, such as `[`, `]`, and `|`, as the Sitemaps protocol requires. The `loc` of a page or sitemap file must not have a fragment (`#…`), because a sitemap lists whole pages. It does not convert host names: give a non-ASCII host in its Punycode form (`xn--…`), for example with `idn_to_ascii()`. A Unicode host throws `SeoInvalidArgumentException`.

> **News Fields Handling:** In `SitemapNewsDTO` and in a raw `news` array, the `publicationDate` is accepted as-is and rendered exactly as provided. The `publicationLanguage` is a language code of two or three letters without a country, such as `en`, or `zh-cn` or `zh-tw`; any other value throws. Required fields are trimmed, and providing empty required values throws a `SeoInvalidArgumentException`. Optional empty strings are normalized to `null` and are entirely omitted from the XML output. `XMLWriter` escapes markup in all text values. Text that is not valid UTF-8, or that contains a character XML 1.0 forbids, throws a `SeoInvalidArgumentException` naming the element; for example, truncating Arabic text with `substr()` can split a character.
>
> The optional `access`, `genres`, `keywords`, and `stockTickers` fields are not in Google's current [news sitemap reference](https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap). They are still rendered when you supply them.
>
> The URL of a page has fewer than 2,048 characters once encoded, and one page has at most 1,000 images. A longer URL or
> another image throws.
>
> Google reads at most 1,000 news items in one file, and only articles of the last two days. The renderer does not check this.
> `GoogleNewsSitemapValidator` of the [protocol and provider checks](protocol-and-provider-checks.md) checks the number, and also the age when
> you pass the current time as `google_news.reference_time`.

> **Image fields:** `SitemapImageDTO` also accepts and writes `title`, `caption`, `geoLocation`, and `license`. Google no longer uses them, so give `loc` only.

> **Video limits:** The `duration` is from 1 to 28800 seconds (8 hours), and the `description` has at most 2,048 characters, as [Google requires](https://developers.google.com/search/docs/crawling-indexing/sitemaps/video-sitemaps). Other values throw. Google's [schema file](https://www.google.com/schemas/sitemap-video/1.1/sitemap-video.xsd) also limits the `title` to 100 characters, which its guide does not mention and the package does not check.

> **Optional video tags:** `SitemapVideoDTO` and raw video arrays also accept `expirationDate`, `rating` (0.0 to 5.0), `viewCount`, `familyFriendly`, `requiresSubscription`, `live`, `uploader` with `uploaderInfo`, and up to 32 `tags`. `countries` with `countryRelationship` renders `video:restriction`, and `platforms` with `platformRelationship` renders `video:platform`; each relationship is `allow` (the default) or `deny`. `countries` holds two-letter codes such as `EG`, and `platforms` holds `web`, `mobile`, or `tv`. `uploaderInfo` needs `uploader`, which has at most 255 characters. Google requires `uploaderInfo` to be on the same domain as the page URL, and the package does not check that.

> **Dates:** `lastmod` accepts `YYYY-MM-DD`, or a full date and time with seconds and a time zone, such as `2026-07-01T10:00:00+02:00`. The offset goes up to `14:00`, and fractions of a second are allowed.
> The `publicationDate` and `expirationDate` of a video follow the same rule without fractions. The `publicationDate` of a news item is written as you give it. The [protocol and provider checks](protocol-and-provider-checks.md)
> look for the forms that Google accepts.

> **What search engines read:** [Google](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap) and [Bing](https://blogs.bing.com/webmaster/2025/7/Keeping-Content-Discoverable-with-Sitemaps-in-AI-Powered-Search/) ignore `priority` and `changefreq`. They use `lastmod` to visit changed pages sooner, so give the time of the last real change, not the time that you made the file. Bing advises a date with a time.

This is XML generation from supplied DTOs. The Host serves it from a route or
file and handles HTTP headers, sitemap discovery, and provider submission.

## Sitemap index XML

To render a sitemap index directly to an XML string, use the `SitemapIndexXmlStringRenderer`. `renderIndex([])` throws `SeoInvalidArgumentException`, because an index needs at least one Sitemap.

```php
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;

$renderer = new SitemapIndexXmlStringRenderer();

// These are the same two entries as sitemap-output.php.
$dto = new SitemapIndexEntryDTO('https://example.com/sitemap-pages.xml', '2026-07-01');
echo $renderer->renderEntry($dto);

// Example with associative array
$arrayEntry = [
    'loc' => 'https://example.com/sitemap-news.xml',
    'lastmod' => '2026-07-02',
];
echo $renderer->renderEntry($arrayEntry);

// Render the full index
echo $renderer->renderIndex([$dto, $arrayEntry]);
```

The exact entries in [`sitemap-output.php`](../../../examples/sitemap-output.php)
produce this complete sitemap index. This shows the final `renderIndex()`
result; the two separate `renderEntry()` results are omitted:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><sitemap><loc>https://example.com/sitemap-pages.xml</loc><lastmod>2026-07-01</lastmod></sitemap><sitemap><loc>https://example.com/sitemap-news.xml</loc><lastmod>2026-07-02</lastmod></sitemap></sitemapindex>
```

### More than 50,000 URLs

The [Sitemaps protocol](https://www.sitemaps.org/protocol.html#index) allows at most 50,000 URLs and 50 MB
(52,428,800 bytes) in one file. The library throws `SeoInvalidArgumentException` above these limits, so split the URLs
into several files and list the files in an index:

```php
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapIndexXmlStringRenderer;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

$files = [];
foreach (array_chunk($urls, 50000) as $index => $chunk) {
    $name = 'sitemap-' . ($index + 1) . '.xml';
    file_put_contents($publicPath . '/' . $name, (new SitemapXmlStringRenderer())->renderUrlSet($chunk));
    $files[] = new SitemapIndexEntryDTO('https://example.com/' . $name);
}

file_put_contents($publicPath . '/sitemap.xml', (new SitemapIndexXmlStringRenderer())->renderIndex($files));
```

`$urls` is your list of `SitemapUrlDTO` objects or arrays, and `$publicPath` is the folder that your site serves. For a
very large site, load each part from the database when you write its file. Search engines need only `sitemap.xml`, for
example in the `Sitemap` line of `robots.txt`.

The renderer serializes the entries it receives. It does not fetch the files,
publish the index, or confirm that any search engine has processed it.

### Compressed files

A Sitemap file can be compressed with gzip. Compress the XML yourself, and list the file with its `.xml.gz` name in the
index. The 50 MB limit is for the size before compression:

```php
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;

$xml = (new SitemapXmlStringRenderer())->renderUrlSet($urls);
file_put_contents($publicPath . '/sitemap-1.xml.gz', gzencode($xml, 9));
```

`gzencode()` needs the PHP `zlib` extension. If your server already compresses its
responses, you do not need this.

## SitemapGeneratorService

The core `SitemapGeneratorService` remains available. It is responsible for orchestrating sitemap generation logic and returning structured DTOs (`SitemapGenerationResultDTO`), which represents a structural abstraction over the XML data.

The core service outputs objects intended for further processing or structured output handling, while the `SitemapXmlStringRenderer` (demonstrated above) is specifically a presentation-layer helper designed to quickly output standard XML strings for web consumption.

`generateUrlSitemap()` accepts strict `SitemapUrlDTO` entries and preserves their alternates, images, videos, and news children. For the same DTO URL entries, its `result->xml` uses the same canonical serialization and matches `SitemapXmlStringRenderer` output; the generator remains typed-DTO-only while the Web renderer also supports raw associative URL entries. `generateSitemapIndex()` likewise remains limited to shared sitemap-index DTOs.

```php
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;

$generator = new SitemapGeneratorService();

$urls = [
    new SitemapUrlDTO('https://example.com/generated-1'),
    new SitemapUrlDTO('https://example.com/generated-2'),
];

// Returns a SitemapGenerationResultDTO containing structured XML content.
$result = $generator->generateUrlSitemap($urls);

// You must take the result output and stream it or respond with it in your host application controller.
// The service itself does not emit an HTTP response.
$xmlContent = $result->xml;
echo $xmlContent;
```

For those two entries, the executed service's `result->xml` is:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/generated-1</loc></url><url><loc>https://example.com/generated-2</loc></url></urlset>
```
