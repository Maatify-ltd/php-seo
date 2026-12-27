<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

/*
 * Every page preset rejects a misspelled option, because ignoring it leaves the page without the tag.
 */

/** @param callable(array<string, mixed>): mixed $call */
function presetOptionNamesAssert(string $label, callable $call): void
{
    $call(['canonicalUrl' => 'https://example.com/a', 'robots' => 'noindex', 'imageUrl' => 'https://example.com/a.jpg', 'siteName' => 'Site', 'locale' => 'ar_EG', 'openGraphType' => 'website', 'twitterCard' => 'summary', 'twitterSite' => '@site', 'twitterCreator' => '@me', 'breadcrumbs' => [['name' => 'Home', 'url' => 'https://example.com']], 'extraSchemas' => [], 'hreflang' => ['ar' => 'https://example.com/ar']]);
    $call(['canonicalBaseUrl' => 'https://example.com', 'canonicalPath' => 'a', 'queryParams' => ['page' => 2], 'allowedQueryParams' => ['page']]);

    foreach ([['canonicalURL' => 'https://example.com/a'], ['canonical' => 'https://example.com/a', 'robots' => 'noindex'], ['canonicalUrl' => 'https://example.com/a', 'image' => 'a.jpg']] as $options) {
        try {
            $call($options);
        } catch (SeoInvalidArgumentException $exception) {
            $name = array_key_exists('image', $options) ? 'image' : array_key_first($options);
            if (str_starts_with($exception->getMessage(), "Field [{$name}] is invalid: There is no such option. The options are canonicalUrl, ")) {
                continue;
            }
            fwrite(STDERR, "{$label}: {$exception->getMessage()}\n");
            exit(1);
        }

        fwrite(STDERR, "{$label} accepted " . json_encode($options) . "\n");
        exit(1);
    }
}

$article = ['author' => 'Sara', 'datePublished' => '2026-01-01'];
$business = ['name' => 'Shop'];
presetOptionNamesAssert('generic', static fn(array $options) => SeoPagePresetFactory::generic('T', null, $options));
presetOptionNamesAssert('home', static fn(array $options) => SeoPagePresetFactory::home('T', null, $options));
presetOptionNamesAssert('category', static fn(array $options) => SeoPagePresetFactory::category('T', null, [], $options));
presetOptionNamesAssert('product', static fn(array $options) => SeoPagePresetFactory::product('T', null, ['name' => 'Mug', 'unknown' => 1], $options));
presetOptionNamesAssert('article', static fn(array $options) => SeoPagePresetFactory::article('T', null, $article, $options));
presetOptionNamesAssert('breadcrumb', static fn(array $options) => SeoPagePresetFactory::breadcrumb('T', null, [['name' => 'Home', 'url' => null]], $options));
presetOptionNamesAssert('searchResults', static fn(array $options) => EcommerceSeoPresetFactory::searchResults('T', null, [], $options));
presetOptionNamesAssert('offerLanding', static fn(array $options) => EcommerceSeoPresetFactory::offerLanding('T', null, [], $options));
presetOptionNamesAssert('authorPage', static fn(array $options) => ContentSeoPresetFactory::authorPage('T', null, ['name' => 'Sara'], $options));
presetOptionNamesAssert('businessHome', static fn(array $options) => LocalBusinessSeoPresetFactory::businessHome('T', null, $business, $options));
presetOptionNamesAssert('locationPage', static fn(array $options) => LocalBusinessSeoPresetFactory::locationPage('T', null, $business, $options));
presetOptionNamesAssert('servicePage', static fn(array $options) => LocalBusinessSeoPresetFactory::servicePage('T', null, ['name' => 'Repair'], $business, $options));
presetOptionNamesAssert('contactPage', static fn(array $options) => LocalBusinessSeoPresetFactory::contactPage('T', null, $business, [], $options));

echo "Preset option name tests passed\n";
