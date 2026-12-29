<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\BingWebmaster\DTO\BingWebmasterCrawlIssueDTO;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Mapper\HreflangLinkRenderer;
use Maatify\Seo\IndexNow\DTO\IndexNowRequestDTO;
use Maatify\Seo\JsonLd\DTO\OrganizationSchemaDTO;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateStatusListResultDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductStatusResultDTO;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleAnalyticsResultDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleDetectedItemDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleRichResultItemDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleRichResultsResultDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;
use Maatify\Seo\Social\ValueObject\SocialMetaCollection;
use Maatify\Seo\Validation\DTO\SeoValidationBatchReportDTO;
use Maatify\Seo\Validation\DTO\SeoValidationResultDTO;

/*
 * A wrong item in a list throws the exception of the package, a sitemap keeps the limits of one page, and a robots rule
 * is found as it was added.
 */

function listLimitAssert(string $label, bool $condition): void
{
    if (!$condition) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

function listLimitRefused(string $label, callable $call, string $field = ''): void
{
    try {
        $call();
    } catch (SeoInvalidArgumentException $exception) {
        listLimitAssert($label . ' names the field ' . $field, str_contains($exception->getMessage(), "[{$field}"));

        return;
    }

    listLimitAssert($label . ' must be refused', false);
}

/**
 * @param class-string $class
 * @param array<int|string, mixed> $arguments
 */
function listLimitMake(string $class, array $arguments): object
{
    return (new ReflectionClass($class))->newInstanceArgs($arguments);
}

// Wrong items, as a caller without static analysis can pass them. Reflection passes them past the declared types.
$call = static fn(object $object, string $method, array $arguments): mixed => (new ReflectionMethod($object, $method))->invokeArgs($object, $arguments);
$wrong = [null];
$meta = new MetaTagsDTO('T', 'D', null);
foreach ([
    'crawl issues' => static fn() => listLimitMake(BingWebmasterCrawlIssueDTO::class, ['https://example.com/', 404, $wrong, 0, 0]),
    'IndexNow URLs' => static fn() => listLimitMake(IndexNowRequestDTO::class, ['https://api.indexnow.org/indexnow', 'example.com', 'abcdefgh', $wrong]),
    'sameAs URLs' => static fn() => listLimitMake(OrganizationSchemaDTO::class, ['name' => 'a', 'sameAsUrls' => $wrong]),
    'schema graph' => static fn() => $call(new SchemaGeneratorService(), 'generateGraph', [$wrong]),
    'query parameters' => static fn() => $call(new CanonicalUrlBuilder(), 'preserveQueryParams', [$wrong]),
    'hreflang list' => static fn() => $call(new HreflangLinkRenderer(), 'render', [$wrong]),
    'hreflang map' => static fn() => $call(new HreflangLinkRenderer(), 'render', [['hreflang' => 5, 'url' => 'https://example.com/']]),
    'preset schemas' => static fn() => listLimitMake(SeoPagePresetOutputDTO::class, ['metaTags' => $meta, 'canonicalUrl' => null, 'robots' => 'index', 'schemas' => $wrong]),
    'preset hreflang links' => static fn() => listLimitMake(SeoPagePresetOutputDTO::class, ['metaTags' => $meta, 'canonicalUrl' => null, 'robots' => 'index', 'hreflangLinks' => $wrong]),
    'analytics rows' => static fn() => listLimitMake(SearchConsoleAnalyticsResultDTO::class, ['google', $wrong, null, null, null]),
    'detected items' => static fn() => listLimitMake(SearchConsoleDetectedItemDTO::class, ['Product', $wrong]),
    'rich result issues' => static fn() => listLimitMake(SearchConsoleRichResultItemDTO::class, ['a', $wrong]),
    'rich results' => static fn() => listLimitMake(SearchConsoleRichResultsResultDTO::class, ['PASS', $wrong]),
    'social tags' => static fn() => listLimitMake(SocialMetaCollection::class, [$wrong]),
    'validation issues' => static fn() => listLimitMake(SeoValidationResultDTO::class, [$wrong]),
    'validation reports' => static fn() => listLimitMake(SeoValidationBatchReportDTO::class, [true, true, 1, 1, 0, 1, 0, 0, 0, 0, 100.0, 100, 100, $wrong, ['status' => 'a', 'message' => 'b']]),
    'site verifications' => static fn() => listLimitMake(MetaTagsDTO::class, ['title' => 'T', 'description' => 'D', 'canonicalUrl' => null, 'siteVerifications' => $wrong]),
    'Open Graph tags' => static fn() => listLimitMake(MetaTagsDTO::class, ['title' => 'T', 'description' => 'D', 'canonicalUrl' => null, 'openGraphTags' => [['name' => 'a']]]),
    'crawler robots' => static fn() => listLimitMake(MetaTagsDTO::class, ['title' => 'T', 'description' => 'D', 'canonicalUrl' => null, 'crawlerRobots' => ['a' => 5]]),
    'preset social tags' => static fn() => listLimitMake(SeoPagePresetOutputDTO::class, ['metaTags' => $meta, 'canonicalUrl' => null, 'robots' => 'index', 'socialTags' => $wrong]),
    'destination statuses' => static fn() => listLimitMake(MerchantCenterProductStatusResultDTO::class, ['productName' => 'a', 'destinationStatuses' => $wrong, 'itemLevelIssues' => [], 'creationDate' => null, 'lastUpdateDate' => null, 'googleExpirationDate' => null]),
    'aggregate statuses' => static fn() => listLimitMake(MerchantCenterAggregateStatusListResultDTO::class, ['statuses' => $wrong, 'nextPageToken' => null]),
] as $label => $refused) {
    listLimitRefused($label, $refused);
}

// The message names the item.
listLimitRefused('a wrong sameAs URL', static fn() => listLimitMake(OrganizationSchemaDTO::class, ['name' => 'a', 'sameAsUrls' => ['https://example.com/', null]]), 'sameAsUrls.1');

// The Sitemaps protocol wants fewer than 2,048 characters for the URL of a page.
$prefix = 'https://example.com/';
$longest = $prefix . str_repeat('a', 2047 - strlen($prefix));
$sitemaps = new SitemapGeneratorService();
listLimitAssert('a loc of 2,047 characters is written', str_contains($sitemaps->generateUrlSitemap([new SitemapUrlDTO($longest)])->xml, $longest));
listLimitRefused('a loc of 2,048 characters', static fn() => new SitemapUrlDTO($longest . 'a'));
listLimitRefused('a long loc in an array', static fn() => $sitemaps->generateUrlSitemap([['loc' => $longest . 'a']]));
listLimitRefused('a loc that is long only when encoded', static fn() => new SitemapUrlDTO($prefix . str_repeat(' a', 600)));

// Google reads at most 1,000 images of one page.
$images = array_fill(0, 1000, new SitemapImageDTO('https://example.com/a.jpg'));
listLimitAssert('1,000 images are written', substr_count($sitemaps->generateUrlSitemap([new SitemapUrlDTO($prefix, images: $images)])->xml, '<image:image>') === 1000);
listLimitRefused('1,001 images', static fn() => new SitemapUrlDTO($prefix, images: [...$images, $images[0]]));
listLimitRefused('1,001 images in an array', static fn() => $sitemaps->generateUrlSitemap([['loc' => $prefix, 'images' => array_fill(0, 1001, ['loc' => 'https://example.com/a.jpg'])]]));

// A rule that crawlers know is found without regard to case and spaces.
$robots = (new MetaRobotsBuilder())->add('NOINDEX')->add('max-snippet: 5')->add('My-Rule');
listLimitAssert('has() finds the rule in another case', $robots->has('NOINDEX') && $robots->has(' noindex ') && $robots->has('max-snippet: 5'));
listLimitAssert('a custom rule keeps its case', $robots->has('My-Rule') && !$robots->has('my-rule'));
listLimitAssert('a list of rules needs all of them', $robots->has('NOINDEX, max-snippet: 5') && !$robots->has('noindex, nofollow') && !$robots->has(''));
$robots->remove('NoIndex, max-snippet:5');
listLimitAssert('remove() removes them', $robots->toArray() === ['My-Rule']);

echo "OK\n";
