<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Metadata\Mapper\MetaTagsHtmlRenderer;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

/*
 * A required text, or a value of the page data, that holds only whitespace is an empty value. A blank option is left out.
 */

function blankTextAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$home = 'https://example.com/';
$shop = ['name' => 'Shop', 'telephone' => '1'];
$post = ['author' => 'Sara', 'datePublished' => '2026-01-01'];

/** @var array<string, Closure(string): mixed> $calls */
$calls = [
    'title' => static fn(string $blank): mixed => (new FluentSeoBuilder())->title($blank),
    'robots' => static fn(string $blank): mixed => (new FluentSeoBuilder())->robots($blank),
    'title ' => static fn(string $blank): mixed => SeoPagePresetFactory::generic($blank),
    'name' => static fn(string $blank): mixed => (new BreadcrumbJsonLdBuilder())->addItem($blank, 'https://example.com/'),
    'product.name' => static fn(string $blank): mixed => SeoPagePresetFactory::product('Mug', null, ['name' => $blank]),
    'product.sku' => static fn(string $blank): mixed => SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'sku' => $blank]),
    'product.brand' => static fn(string $blank): mixed => SeoPagePresetFactory::product('Mug', null, ['name' => 'Mug', 'brand' => $blank]),
    'article.author' => static fn(string $blank): mixed => ContentSeoPresetFactory::article('News', null, ['author' => $blank] + $post),
    'article.publisher' => static fn(string $blank): mixed => ContentSeoPresetFactory::article('News', null, ['publisher' => $blank] + $post),
    'article.section' => static fn(string $blank): mixed => ContentSeoPresetFactory::article('News', null, ['section' => $blank] + $post),
    'publicationName' => static fn(string $blank): mixed => new SitemapNewsDTO($blank, 'en', '2026-01-01', 'News'),
    'title  ' => static fn(string $blank): mixed => new SitemapNewsDTO('Daily', 'en', '2026-01-01', $blank),
    'description' => static fn(string $blank): mixed => new SitemapVideoDTO('https://example.com/t.jpg', 'Video', $blank, 'https://example.com/v.mp4'),
    'offer.seller' => static fn(string $blank): mixed => EcommerceSeoPresetFactory::offerLanding('Mug', null, ['seller' => $blank]),
    'business.name' => static fn(string $blank): mixed => LocalBusinessSeoPresetFactory::locationPage('Shop', null, ['name' => $blank] + $shop),
    'business.telephone' => static fn(string $blank): mixed => LocalBusinessSeoPresetFactory::locationPage('Shop', null, ['telephone' => $blank] + $shop),
];
foreach ($calls as $field => $call) {
    foreach (['', '  ', "\n", "\u{00A0}", " \u{3000}\u{2003}\n"] as $blank) {
        try {
            $call($blank);
        } catch (SeoInvalidArgumentException $exception) {
            blankTextAssertSame("message for {$field}", 'Field [' . trim($field) . '] must not be empty.', $exception->getMessage());
            blankTextAssertSame("code for {$field}", SeoErrorCode::INVALID_EMPTY_FIELD, $exception->getCode());
            continue;
        }

        fwrite(STDERR, "{$field} accepted " . json_encode($blank) . "\n");
        exit(1);
    }
}

/** @var list<Closure(): mixed> $breadcrumbs */
$breadcrumbs = [
    static fn(): mixed => (new BreadcrumbJsonLdBuilder())->addItem('Home', ''),
    static fn(): mixed => (new BreadcrumbJsonLdBuilder())->addItem('Home', ' '),
    static fn(): mixed => SeoPagePresetFactory::generic('Page', null, ['breadcrumbs' => [['name' => ' ', 'url' => $home]]]),
    static fn(): mixed => SeoPagePresetFactory::generic('Page', null, ['breadcrumbs' => [['name' => 'Home', 'url' => ' ']]]),
];
foreach ($breadcrumbs as $index => $call) {
    try {
        $call();
    } catch (SeoInvalidArgumentException) {
        continue;
    }

    fwrite(STDERR, "breadcrumb {$index} was accepted\n");
    exit(1);
}

$plain = SeoPagePresetFactory::generic('Page')->html;
blankTextAssertSame('a blank image option leaves no trace', $plain, SeoPagePresetFactory::generic('Page', null, ['imageUrl' => ' '])->html);
blankTextAssertSame('a blank site name leaves no trace', SeoPagePresetFactory::home('Shop')->html, SeoPagePresetFactory::home('Shop', null, ['siteName' => ' '])->html);

// A non-breaking space alone is blank too. Inside a text, or as text that is not UTF-8, nothing changes.
$space = "\u{00A0}";
blankTextAssertSame('a blank option of a non-breaking space', $plain, SeoPagePresetFactory::generic('Page', $space, ['imageUrl' => $space, 'siteName' => $space])->html);
blankTextAssertSame('a spaced title stays as it is', 'ABC' . $space . '1', (new FluentSeoBuilder())->title('ABC' . $space . '1')->buildPayload()->metaTags->title);
foreach ([$space, ' ', "\u{2003}\n"] as $blank) {
    blankTextAssertSame('no canonical URL in the builder', '', (new FluentSeoBuilder())->title('Page')->canonical($blank)->buildPayload()->metaTags->canonicalUrl);
    blankTextAssertSame('a blank canonicalUrl option', $plain, SeoPagePresetFactory::generic('Page', null, ['canonicalUrl' => $blank])->html);
    $category = EcommerceSeoPresetFactory::categoryListing('Page', null, [], ['canonicalBaseUrl' => 'https://example.com', 'canonicalPath' => $blank]);
    blankTextAssertSame('a blank canonicalPath option', ['https://example.com', false], [$category->canonicalUrl, str_contains($category->html, 'example.com/' . $blank)]);
}
blankTextAssertSame('a URL that is not UTF-8 stays', false, mb_check_encoding(BlankText::trimUrl(" https://example.com/\xff "), 'UTF-8'));
$tags = new MetaTagsDTO(title: 'Page', description: $space, canonicalUrl: null, robots: 'noindex', openGraphTitle: 'Page', openGraphDescription: $space, openGraphUrl: null, twitterTitle: 'Page', twitterDescription: $space);
blankTextAssertSame('no tag holds only a space', false, str_contains((new MetaTagsHtmlRenderer())->render($tags), $space));
$codes = array_column(SeoMetaValidator::validate(['title' => $space, 'description' => $space])->issues, 'code');
blankTextAssertSame('the validator reports a missing title and description', ['missing_title', 'missing_description'], array_values(array_intersect(['missing_title', 'missing_description'], $codes)));

echo "Blank text tests passed\n";
