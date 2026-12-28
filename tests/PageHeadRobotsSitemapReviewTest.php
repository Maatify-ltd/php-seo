<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Builder\HreflangLinkBuilder;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapXmlStringRenderer;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;

function pageHeadAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

function pageHeadAssertThrows(string $label, string $message, callable $call): void
{
    try {
        $call();
    } catch (SeoInvalidArgumentException $exception) {
        pageHeadAssertSame($label, true, str_contains($exception->getMessage(), $message));

        return;
    }

    throw new RuntimeException("Assertion failed: {$label} should throw.");
}

// A space in a robots.txt path.
$rule = new RobotsRuleDTO('*', allow: ['/my shop/new'], disallow: ['/my shop/ ', '/a%20b', '/*?q=a b$']);
pageHeadAssertSame('encoded space', "User-agent: *\nAllow: /my%20shop/new\nDisallow: /my%20shop/\nDisallow: /a%20b\nDisallow: /*?q=a%20b$", (new RobotsTxtRenderer())->renderRule($rule));
$codes = [];
foreach ((new Rfc9309RobotsValidator())->validate(new RobotsTxtValidationInputDTO("User-agent: *\nDisallow: /my shop/\nDisallow: /a%20b \nDisallow: /b # a comment\nDisallow: a b\nDisallow: * b\n"))->diagnostics as $diagnostic) {
    $codes[] = "{$diagnostic->severity} {$diagnostic->code} {$diagnostic->target->line}";
}
pageHeadAssertSame('raw space', ['error robots_rfc9309_path_space_unencoded 2', 'error robots_rfc9309_path_space_unencoded 5', 'error robots_rfc9309_path_pattern_invalid 5', 'error robots_rfc9309_path_space_unencoded 6', 'warning robots_rfc9309_leading_wildcard_compatibility 6'], $codes);

// Hreflang codes.
foreach (['zh_Hant_TW' => 'zh-Hant-TW', 'zh-HANT-tw' => 'zh-Hant-TW', 'ar_EG' => 'ar-EG', 'sr_latn' => 'sr-Latn', 'es_419' => 'es-419', 'X-DEFAULT' => 'x-default', 'de-ch-1996' => 'de-CH-1996', 'zh-cmn-hans-cn' => 'zh-cmn-Hans-CN', 'CA_es_Valencia' => 'ca-ES-valencia', 'sr_Latn_RS_ekavsk' => 'sr-Latn-RS-ekavsk', '-en_' => 'en'] as $given => $expected) {
    $normalized = HreflangLinkDTO::normalizeHreflang($given);
    pageHeadAssertSame($given, [$expected, $expected], [$normalized, HreflangLinkDTO::normalizeHreflang($normalized)]);
}
pageHeadAssertSame('one link for two spellings', 1, count((new HreflangLinkBuilder())->add('zh_Hant_TW', 'https://example.com/a')->replace('zh-Hant-TW', 'https://example.com/b')->all()));
foreach (['english language', 'arabic', 'العربية', 'e', 'en-x-pirate', 'en_US.UTF-8'] as $text) {
    pageHeadAssertThrows($text, "[{$text}] must be a language code", static fn() => new HreflangLinkDTO($text, 'https://example.com/'));
}

pageHeadAssertSame('Link header with a variant', '<https://example.com/>; rel="alternate"; hreflang="ca-ES-valencia"', (new HreflangLinkBuilder())->add('ca-ES-valencia', 'https://example.com/')->toLinkHeader());

// The query of the path and the base URL.
$canonical = static fn(string $path, string $base = 'https://example.com'): CanonicalUrlBuilder => (new CanonicalUrlBuilder($base))->setPath($path);
pageHeadAssertSame('path query', 'https://example.com/shoes?page=2#list', $canonical('/shoes?utm_source=x&page=2&fbclid=1#list')->preserveQueryParams(['page'])->build());
pageHeadAssertSame('base query', 'https://example.com/shoes', $canonical('/shoes', 'https://example.com?utm_source=x')->preserveQueryParams(['page'])->build());
pageHeadAssertSame('array parameter', 'https://example.com/shoes?size%5B%5D=42&size[]=43', $canonical('/shoes?size%5B%5D=42&size[]=43&x=1')->preserveQueryParams(['size'])->build());
pageHeadAssertSame('parameter after the filter', 'https://example.com/shoes?page=3', $canonical('/shoes?page=2')->preserveQueryParams([])->addQueryParam('page', 3)->build());
pageHeadAssertSame('without a filter', 'https://example.com/shoes?utm_source=x&page=3', $canonical('/shoes?utm_source=x&page=2')->addQueryParam('page', 3)->build());
pageHeadAssertSame('null removes', 'https://example.com/a?b=1', $canonical('/a?page=2&b=1')->addQueryParam('page', null)->build());
pageHeadAssertSame('forgotten parameter', 'https://example.com/a?page=2', $canonical('/a?page=2')->addQueryParam('page', 3)->removeQueryParam('page')->build());
pageHeadAssertSame('array name that you set', 'https://example.com/a?size%5B%5D=9', $canonical('/a?size[]=1&size[2]=5')->addQueryParam('size[]', '9')->preserveQueryParams(['size'])->build());
pageHeadAssertSame('exact array name', 'https://example.com/a?size[]=1', $canonical('/a?size[]=1&x=2')->preserveQueryParams(['size[]'])->build());
pageHeadAssertSame('question mark in a value', 'https://example.com/s?q=what?&page=3', $canonical('/s?q=what?')->addQueryParam('page', 3)->build());
pageHeadAssertSame('question mark before the base query', 'https://example.com/s?q=what?&lang=ar', (new CanonicalUrlBuilder('https://example.com?lang=ar'))->setPath('/s?q=what?')->build());
pageHeadAssertSame('other array key', 'https://example.com/a?filter[d]=2&filter%5Bc%5D=9', $canonical('/a?filter[c]=1&filter[d]=2')->addQueryParam('filter[c]', '9')->build());
pageHeadAssertSame('null for an array key', 'https://example.com/a?filter[d]=2', $canonical('/a?filter[c]=1&filter[d]=2')->addQueryParam('filter[c]', null)->build());
pageHeadAssertSame('null for a list', 'https://example.com/a?sizes=2', $canonical('/a?size[]=1&size[c][d]=1&sizes=2')->addQueryParam('size', null)->build());
pageHeadAssertSame('one array key is allowed', 'https://example.com/a?filter[c]=1', $canonical('/a?filter[c]=1&filter[d]=2')->preserveQueryParams(['filter[c]'])->build());
pageHeadAssertSame('empty query', 'https://example.com/a?page=3', $canonical('/a?')->addQueryParam('page', 3)->build());
pageHeadAssertSame('unchanged query', 'https://example.com/shoes?b=&a', $canonical('/shoes?b=&a')->build());
pageHeadAssertSame('preset filter', 'https://example.com/shoes?page=2', SeoPagePresetFactory::generic('Shoes', null, ['canonicalBaseUrl' => 'https://example.com', 'canonicalPath' => '/shoes?utm_source=x&page=2', 'allowedQueryParams' => ['page']])->canonicalUrl);

// A calculated price has one text everywhere.
$html = EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', 'price' => 0.7 + 0.1, 'salePrice' => 0.1 + 0.2, 'currency' => 'USD'])->html;
pageHeadAssertSame('calculated price', [false, false, true, true], [str_contains($html, '0000'), str_contains($html, '9999'), str_contains($html, '"price":"0.3"'), str_contains($html, '"price":"0.8"')]);

// Errors name the wrong entry, and options are not items.
$mug = ['url' => 'https://example.com/mug', 'name' => 'Mug'];
pageHeadAssertThrows('item index', 'Field [items[1].name]', static fn() => EcommerceSeoPresetFactory::categoryListing('Mugs', null, [$mug, ['name' => ' '] + $mug]));
pageHeadAssertThrows('hreflang position', 'Entry [hreflang.1]: Field [url]', static fn() => SeoPagePresetFactory::generic('T', null, ['hreflang' => [['hreflang' => 'ar', 'url' => 'https://example.com/ar'], ['hreflang' => 'en']]]));
pageHeadAssertThrows('position in the builder', 'Entry [links.en]: Field [url]', static fn() => (new HreflangLinkBuilder())->addMany(['en' => '/en']));
foreach (['author' => ContentSeoPresetFactory::authorPage(...), 'offer' => EcommerceSeoPresetFactory::offerLanding(...)] as $field => $preset) {
    pageHeadAssertThrows("options as {$field}", "Field [{$field}] is invalid: It holds the option [canonicalUrl]", static fn() => $preset('T', null, ['canonicalUrl' => 'https://example.com/']));
    pageHeadAssertSame("a record as {$field}", 'https://example.com/a', $preset('T', null, ['canonicalUrl' => 'https://example.com/'], ['canonicalUrl' => 'https://example.com/a'])->canonicalUrl);
}
pageHeadAssertThrows('robots as author', 'the option [robots]', static fn() => ContentSeoPresetFactory::authorPage('T', null, ['robots' => 'noindex']));
ContentSeoPresetFactory::authorPage('T', null, ['imageUrl' => 'https://example.com/a.jpg', 'locale' => 'ar']);
pageHeadAssertSame('negative zero', false, str_contains((string) json_encode(EcommerceSeoPresetFactory::offerLanding('T', null, ['price' => -0.0, 'currency' => 'EGP'])), '-0'));
pageHeadAssertThrows('options as contact', 'Field [contact]', static fn() => LocalBusinessSeoPresetFactory::contactPage('T', null, ['name' => 'B', 'telephone' => '1'], ['canonicalUrl' => 'https://example.com/']));
pageHeadAssertThrows('misspelled option as items', 'the option [canonicalUrl]', static fn() => (new ReflectionMethod(EcommerceSeoPresetFactory::class, 'categoryListing'))->invoke(null, 'Mugs', null, ['canonicalURL' => 'https://example.com/mugs']));
pageHeadAssertThrows('hreflang key', 'Entry [hreflang.en]: Field [url]', static fn() => SeoPagePresetFactory::generic('T', null, ['hreflang' => ['ar' => 'https://example.com/ar', 'en' => '/en']]));
pageHeadAssertThrows('options as items', 'the option [canonicalUrl]', static fn() => (new ReflectionMethod(EcommerceSeoPresetFactory::class, 'categoryListing'))->invoke(null, 'Mugs', null, ['canonicalUrl' => 'https://example.com/mugs']));

// Sitemaps are written one entry at a time, with the same namespaces, and an error still names its entry.
$xml = (new SitemapXmlStringRenderer())->renderUrlSet([
    new SitemapUrlDTO('https://example.com/a'),
    ['loc' => 'https://example.com/b', 'alternates' => [['hreflang' => 'zh_Hant_TW', 'url' => 'https://example.com/ar/b']], 'images' => [], 'videos' => null],
]);
pageHeadAssertSame('code with an underscore', true, str_contains($xml, 'hreflang="zh-Hant-TW"'));
pageHeadAssertSame('namespaces', [true, false, false, false], array_map(static fn(string $name): bool => str_contains($xml, "xmlns:{$name}="), ['xhtml', 'image', 'video', 'news']));
pageHeadAssertThrows('sitemap entry', 'Entry [urls[1]]', static fn() => (new SitemapXmlStringRenderer())->renderUrlSet([['loc' => 'https://example.com/a'], ['loc' => '/b']]));

echo "Page head, robots.txt, and sitemap review tests passed\n";
