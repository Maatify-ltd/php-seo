<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

function fluentCanonicalAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function fluentCanonicalErrorCode(callable $callback): ?int
{
    try {
        $callback();
    } catch (SeoInvalidArgumentException $exception) {
        return $exception->getCode();
    }

    return null;
}

foreach (['https://example.com/mug', 'http://example.com', 'https://example.com/كوب?color=blue', 'https://my_shop.example.com/'] as $url) {
    fluentCanonicalAssertSame('accepts ' . $url, $url, (new FluentSeoBuilder())->title('Mug')->canonical($url)->buildMetaTags()->canonicalUrl);
}

foreach ([null, '', ' '] as $blank) {
    fluentCanonicalAssertSame('a blank value leaves out the tag', false, str_contains((new FluentSeoBuilder())->title('Mug')->canonical($blank)->render(), 'canonical'));
}

foreach (['/mug', 'mug', '//example.com/mug', 'example.com/mug', 'ftp://example.com/mug', 'https://', 'https://exa mple.com/'] as $url) {
    fluentCanonicalAssertSame('rejects ' . $url, SeoErrorCode::INVALID_URL, fluentCanonicalErrorCode(static fn() => (new FluentSeoBuilder())->canonical($url)));
}

foreach ([' https://example.com/mug', "https://example.com/mug\n"] as $url) {
    $meta = (new FluentSeoBuilder())->title('Mug')->canonical($url)->buildMetaTags();
    fluentCanonicalAssertSame('removes the whitespace around a URL', ['https://example.com/mug', 'https://example.com/mug'], [$meta->canonicalUrl, $meta->openGraphUrl]);
    foreach ([SeoPagePresetFactory::generic('Mug', null, ['canonicalUrl' => $url]), EcommerceSeoPresetFactory::offerLanding('Mug', null, [], ['canonicalUrl' => $url])] as $page) {
        fluentCanonicalAssertSame('removes it in a preset', ['https://example.com/mug', false], [$page->canonicalUrl, preg_match('/" https:|mug(?:\\\\n|\s)/', $page->html) === 1]);
    }
}

// The presets use the fluent builder.
fluentCanonicalAssertSame('preset with canonicalUrl', SeoErrorCode::INVALID_URL, fluentCanonicalErrorCode(static fn() => SeoPagePresetFactory::generic('Mug', null, ['canonicalUrl' => '/mug'])));
fluentCanonicalAssertSame('preset with canonicalPath only', SeoErrorCode::INVALID_URL, fluentCanonicalErrorCode(static fn() => SeoPagePresetFactory::generic('Mug', null, ['canonicalPath' => '/mug'])));
fluentCanonicalAssertSame('preset with a base URL', 'https://example.com/mug', SeoPagePresetFactory::generic('Mug', null, ['canonicalBaseUrl' => 'https://example.com', 'canonicalPath' => '/mug'])->canonicalUrl);

echo "Fluent SEO builder canonical tests passed\n";
