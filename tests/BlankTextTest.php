<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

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
    'offer.seller' => static fn(string $blank): mixed => EcommerceSeoPresetFactory::offerLanding('Mug', null, ['seller' => $blank]),
    'business.name' => static fn(string $blank): mixed => LocalBusinessSeoPresetFactory::locationPage('Shop', null, ['name' => $blank] + $shop),
    'business.telephone' => static fn(string $blank): mixed => LocalBusinessSeoPresetFactory::locationPage('Shop', null, ['telephone' => $blank] + $shop),
];
foreach ($calls as $field => $call) {
    foreach (['', '  ', "\n"] as $blank) {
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

echo "Blank text tests passed\n";
