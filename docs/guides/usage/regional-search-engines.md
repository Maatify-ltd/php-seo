# Yandex, Seznam, and Baidu

[Back to the usage guide](../USAGE_GUIDE.md)

These search engines read the same title, description, and robots tags that this package writes for Google. This page has what differs. If you
want no special rules for them, only prove that you own the site and name your sitemap in robots.txt.

## The example

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;

$robotsTxt = new RobotsTxtDTO(
    rules: [
        new RobotsRuleDTO(userAgent: '*', disallow: ['/admin/']),
        // Seznam opens at most one page every 30 seconds. Its group repeats the paths of the first one.
        new RobotsRuleDTO(userAgent: 'SeznamBot', disallow: ['/admin/'], requestRate: '1/30s'),
        // Keeps the site out of the AI answers of Yandex and Seznam, but not out of their normal results.
        new RobotsRuleDTO(userAgent: 'YandexAdditional', disallow: ['/'], additionalUserAgents: ['YandexAdditionalBot', 'Seznam-Extended']),
    ],
    sitemaps: ['https://example.com/sitemap.xml'],
    // Yandex reads /shop/shirts?ref=mail and /shop/shirts as one page.
    cleanParams: ['ref&sort /shop/'],
);

echo (new RobotsTxtRenderer())->render($robotsTxt), "\n";

// Keeps one page out of Yandex only. robots() must not say index or follow here.
echo (new FluentSeoBuilder())
    ->title('Offers for other countries')
    ->robots('max-image-preview:large')
    ->crawlerRobots('yandex', 'noindex')
    ->withoutSocialDefaults()
    ->render(), "\n";
```

[`regional-search-engines.php`](../../../examples/regional-search-engines.php) runs this code. The robots.txt file:

```text
User-agent: *
Disallow: /admin/

User-agent: SeznamBot
Request-rate: 1/30s
Disallow: /admin/

User-agent: YandexAdditional
User-agent: YandexAdditionalBot
User-agent: Seznam-Extended
Disallow: /

Clean-param: ref&sort /shop/

Sitemap: https://example.com/sitemap.xml
```

The page:

```html
<title>Offers for other countries</title>
<meta name="robots" content="max-image-preview:large">
<meta name="yandex" content="noindex">
```

A crawler follows only the group with its own name, so repeat in it the paths of the `*` group. The Google check of
[robots.txt](robots.md#robots-validation-profiles) accepts the lines of the other companies and does not use them.

## Yandex

- **Own the site:** `siteVerification('yandex-verification', 'your-token')`, in the [home page](page-head.md#site-icon-and-ownership).
- **Keep a page out of Yandex only:** the example shows it. Yandex [says](https://yandex.com/support/webmaster/en/controlling-robot/meta-robots)
  that a rule that allows wins over one that forbids. `FluentSeoBuilder` writes `index,follow` for all crawlers unless you call `robots()`, so
  Yandex may ignore your `noindex`. The [page check](validation.md) reports this as `yandex_robots_conflict`. Leaving out `index` and `follow`
  changes nothing for other crawlers, because they are the default. In a page preset, use the `robots` option.
- **The same page with many URLs:** `cleanParams` writes [`Clean-param`](https://yandex.com/support/webmaster/en/robot-workings/clean-param),
  the query parameters that do not change the page. The names are joined with `&`. The path is optional, and is the start of the URL path.
  Capital and small letters are different. Yandex reads at most 500 characters in one rule, so a value over 487 characters throws; write several
  rules.
  Yandex already ignores `utm_source` and the other common `utm_` names.
- **AI answers:** [`YandexAdditional` or `YandexAdditionalBot`](https://yandex.com/support/webmaster/en/yandex-ai.md) in robots.txt, as in the example.
- **Canonical URL:** Yandex [ignores](https://yandex.com/support/webmaster/en/robot-workings/canonical.md) one on another domain or subdomain,
  apart from `www`. Use a [301 redirect](redirects-and-admin.md) to move a page to another domain, or from HTTP to HTTPS.
- **Languages:** Yandex [no longer reads](https://yandex.com/support/webmaster/en/yandex-indexing/locale-pages) them from a sitemap. Write the
  [`hreflang` links](canonical-and-hreflang.md) in the page.
- **Speed:** Yandex [ignores `Crawl-delay`](https://yandex.com/support/webmaster/en/robot-workings/crawl-delay.md). Set it in Yandex Webmaster.
- **Changed pages:** [IndexNow](index-now.md).

## Seznam

- **Own the site:** `siteVerification('seznam-wmt', 'your-token')`.
- **Keep a page out of Seznam:** use `noindex` for all crawlers, such as `noIndex()`, in the page and not in an `X-Robots-Tag` header. Seznam
  [does not follow](https://o-seznam.cz/napoveda/vyhledavani/seznambot/meta-tag-robots/) `noindex` in a tag with its name, and the page check
  reports it as `seznambot_rule_unsupported`. We found no sure way to keep a page out of Seznam only. A `disallow` for `SeznamBot` in robots.txt
  stops it from opening the page, but Seznam does not say that a page it already knows leaves the results. Do not use both, because SeznamBot
  then never reads the `noindex`.
- **No text under the result:** `crawlerRobots('seznambot', 'nosnippet')`. `nofeaturedsnippet` removes only the
  [large answer box](https://o-seznam.cz/napoveda/vyhledavani/seznambot/zakazani-tvorby-snippetu/).
- **Speed:** `requestRate` writes [`Request-rate`](https://o-seznam.cz/napoveda/vyhledavani/seznambot/robots-txt/): pages, `/`, and a time in `s`,
  `m`, `h`, or `d`. `1/30s 1800-1900` is only for these hours, in [UTC](https://o-seznam.cz/napoveda/vyhledavani/en/crawling-control/). Seznam
  does not go slower than one page in 30 seconds by its Czech page, or 10 seconds by its English page.
- **AI answers:** [`Seznam-Extended`](https://o-seznam.cz/napoveda/vyhledavani/seznambot/zakaz-tvorby-ai-odpovedi-z-vaseho-webu/) in robots.txt.
  For one page, `nosnippet` also does it, but it removes the text under the normal result too.
- **Changed pages:** [IndexNow](index-now.md).

## Baidu

- **Own the site:** copy the name and the value of the tag that Baidu shows you to `siteVerification()`.
- **Order in robots.txt:** Baidu [uses the first line that matches](https://www.baidu.com/search/robots_english.html), and Google the longest one.
  This package writes `allow` before `disallow`. To open a folder inside a closed one, use both, and it works in Baidu too. To close a folder
  inside an open one, use only `disallow`: with `allow: ['/shop/'], disallow: ['/shop/cart/']`, Baidu may open the cart.
- **Rules for one page:** Baidu names only `nofollow` and `noarchive` for its own tag, as in `crawlerRobots('Baiduspider', 'noarchive')`.
- **Sitemap:** a file has [at most 10 MB](https://help.baidu.com/question?prod_id=99&class=0&id=3032) for Baidu, and 50,000 URLs. This package allows
  50 MB, so split a large sitemap into smaller files.
- **Changed pages:** Baidu has its own service in its webmaster tools. This package does not send URLs to it.

We found no text of Baidu about canonical URLs, languages, or structured data, because parts of its documentation need an account.

## Naver

Naver supports [IndexNow](index-now.md). Its documentation could not be read for this page, so check the other rules in
[Naver Search Advisor](https://searchadvisor.naver.com/).

## Check the result

This page follows the documentation of these companies on December 28, 2026. It was not tested with their services. Check your robots.txt and
your pages in their webmaster tools.
