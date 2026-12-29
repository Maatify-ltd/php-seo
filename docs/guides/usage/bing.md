# Bing

[Back to the usage guide](../USAGE_GUIDE.md)

Bing reads the same tags, schemas, and sitemaps that this package writes for Google. Copilot, the AI assistant of Microsoft, uses its index.
This page has what differs.

## Get found

1. Prove that you own the site in [Bing Webmaster Tools](https://www.bing.com/webmasters), with
   [`siteVerification('msvalidate.01', 'your-token')`](page-head.md#site-icon-and-ownership).
2. Name your sitemap in [robots.txt](robots.md#robotstxt). Bing ignores `priority` and `changefreq`, and uses
   [`lastmod`](sitemaps.md), best with a time.
3. Tell Bing about each new, changed, or removed page with [IndexNow](index-now.md).
4. When a page moves for good, use a [301 redirect](redirects-and-admin.md). Bing wants 302 only for a move of less than two days.
   For a deleted page, it asks for the status 404, which your application sends.

The [guidelines of Bing](https://www.bing.com/webmasters/help/webmaster-guidelines-30fba23a) have the rest, such as how to write the content.

## Choose how AI uses your pages

If AI may use your pages, do nothing. That is the default, and none of these rules changes your place in the normal results of Bing.

Microsoft has [two rules](https://www.bing.com/webmasters/help/new-ai-preferences-2t1cc16d), and follows them from February 1, 2027:

| Rule | What it decides | Values |
|---|---|---|
| `ai-training` | Whether the content may train generative AI models | `allow`, `disallow` |
| `ai-grounding` | Whether AI answers, such as those of Copilot, may use the content | `allow`, `disallowextended`, `disallow` |

`disallowextended` allows the answers of Microsoft itself, but not those of other companies that use its services. A page that you keep out
of the answers also loses their links to it.

[`bing.php`](../../../examples/bing.php) runs the code for one page and for the whole site.

### One page

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;

echo (new FluentSeoBuilder())
    ->title('Market Report')
    ->crawlerRobots('bingbot', (new MetaRobotsBuilder())->aiTraining('disallow')->aiGrounding('disallowextended'))
    ->withoutSocialDefaults()
    ->render();
```

```html
<title>Market Report</title>
<meta name="robots" content="index,follow">
<meta name="bingbot" content="ai-training:disallow, ai-grounding:disallowextended">
```

`aiTraining()` and `aiGrounding()` refuse a wrong value. A text such as `crawlerRobots('bingbot', 'ai-grounding:disallow')` is written as you
give it, but the [page check](validation.md) reports a wrong value in it. A page preset has the same as its [`crawlerRobots` option](page-presets.md#page-presets).

A file such as a PDF has no tags. Send a header instead:

```php
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;

header('X-Robots-Tag: bingbot: ' . (new MetaRobotsBuilder())->aiTraining('disallow')->build());
```

### The whole site

Only `ai-training` has a rule for the whole site or a folder, in robots.txt. `ai-grounding` needs the tag or header on each page.

```php
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;

echo (new RobotsTxtRenderer())->render(new RobotsTxtDTO(
    rules: [
        new RobotsRuleDTO(userAgent: '*', disallow: ['/admin/']),
        new RobotsRuleDTO(userAgent: RobotsRuleDTO::AI_TRAINING, disallow: ['/']),
    ],
));
```

```text
User-agent: *
Disallow: /admin/

User-agent: __usage_ai-training
Disallow: /
```

This group blocks no crawler. For Microsoft, the rule of a page wins over it. It follows an Internet-Draft, which is not yet a standard of the IETF, and
Microsoft says that the syntax can still change. It is not only for Microsoft: Google plans to support it in early 2027, and Anthropic (Claude) has started to follow
the same draft. For ChatGPT, Claude, and others, see [AI crawlers](ai-crawlers.md).

### If you use `noarchive` or `nocache`

Until March 1, 2027, `noarchive` keeps a page out of the answers and the training, and `nocache` limits both to its URL, title, and snippet.
A page with both counts as `nocache`. After that day, they are only about the cached copy of a page. Before it:

1. Write the new rules in your pages, and the training rule in robots.txt if you prefer.
2. For `ai-grounding`, also save your choice in Bing Webmaster Tools, which offers this only to sites that used the old rules on
   December 15, 2026. It counts until Bing visits the page again, at the latest until September 30, 2027. Without it, AI answers may use
   the page from March 1 until that visit.

When Microsoft finds one of the new rules on a site, it ignores `noarchive` and `nocache` on that site, so write every rule that you need.

## Hide a part of a page

Bing and [Google](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag#data-nosnippet-attr) do not show a part with
`data-nosnippet` in their results. Bing also
[keeps it out of AI answers](https://blogs.bing.com/webmaster/2025/10/Bing-Introduces-Support-for-the-data-nosnippet-HTML-Attribute/),
and still uses it for the ranking. For Google, put it on a `span`, `div`, or `section`. Write it in your template, because the package does not write the body of a page:

```html
<div data-nosnippet>Only for subscribers</div>
```

The guidelines of Bing also name a `data-snippet` attribute for the text that it may show or cite, without more details.

## Products

For search, Bing [reads JSON-LD](https://www.bing.com/webmasters/help/marking-up-your-site-with-structured-data-3a93e731), the format of the
[product schema](product-data.md) that this package writes. For ads, Microsoft Merchant Center also needs a
[product feed](https://help.ads.microsoft.com/apex/index/3/en/51084), which this package does not write. The price in the feed must be the
price on the page. In the feed, write the availability of the schema in the words of Microsoft:

| Schema | Feed |
|---|---|
| `InStock`, `LimitedAvailability` | `in stock` |
| `OutOfStock`, `SoldOut`, `Discontinued` | `out of stock` |
| `PreOrder`, `PreSale` | `preorder` |

Microsoft gives no word for the other values, such as `BackOrder`. Choose one of the three yourself, because a product without a value counts
as `in stock`.

For the schema of your page, Merchant Center [names only microdata](https://help.ads.microsoft.com/apex/index/3/en/56885), which is the
schema as attributes in the HTML. This package does not write it. If Merchant Center does not read your prices, add it in your template.

[`MerchantCenterDiagnosticsService`](merchant-center.md) reads only the Merchant Center of Google.

## The crawlers of Bing

| [Crawler](https://www.bing.com/webmasters/help/which-crawlers-does-bing-use-8c184ec0) | What it reads your pages for |
|---|---|
| `bingbot` | The results of Bing and Copilot. Do not block it |
| `adidxbot` | Quality checks of Bing ads |
| `BingPreview` | Page snapshots for Bing |
| `MicrosoftPreview` | Page previews in Microsoft products |
| `BingVideoPreview` | Video previews in Bing |

A crawler follows only the group with its own name in robots.txt, so repeat in it the paths of the `*` group. Bing also follows `Crawl-delay`.

## Check the result

[Read the reports of Bing](bing-webmaster.md) in your application: search queries, traffic, and pages that Bing could not read.

Open the page in URL Inspection of Bing Webmaster Tools. The package follows the documentation of Microsoft for the AI rules. They were
not tested with Bing, which starts to follow them on February 1, 2027.
