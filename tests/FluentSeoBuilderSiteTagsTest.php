<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Metadata\Mapper\MetaTagsHtmlRenderer;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;

/*
 * The favicon and the site verification tags of a home page.
 */

function siteTagsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$page = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())->title('Home')->withoutSocialDefaults();
$plain = "<title>Home</title>\n<meta name=\"robots\" content=\"index,follow\">";

siteTagsAssertSame('no tags by default', $plain, $page()->render());
siteTagsAssertSame(
    'all tags, in order',
    $plain . "\n" . implode("\n", [
        '<link rel="icon" href="/favicon.ico?v=1&amp;s=48">',
        '<meta name="google-site-verification" content="abc_-1">',
        '<meta name="google-site-verification" content="def">',
        '<meta name="msvalidate.01" content="ABC">',
    ]),
    $page()
        ->favicon(" /favicon.ico?v=1&s=48\u{200B}")
        ->siteVerification('google-site-verification', "\u{A0}abc_-1 ")
        ->siteVerification('google-site-verification', 'def')
        ->siteVerification('msvalidate.01', 'ABC')
        ->siteVerification('google-site-verification', 'abc_-1')
        ->render(),
);
foreach ([null, '', ' '] as $empty) {
    siteTagsAssertSame('an empty favicon', $plain, $page()->favicon('/favicon.ico')->favicon($empty)->render());
}
siteTagsAssertSame(
    'the values of the DTO',
    ['favicon_url' => 'https://example.com/i.png', 'site_verifications' => [['name' => 'yandex-verification', 'content' => '1']], 'open_graph_image_width' => null, 'open_graph_image_height' => null, 'open_graph_tags' => [], 'crawler_robots' => []],
    array_slice($page()->favicon('https://example.com/i.png')->siteVerification('yandex-verification', '1')->buildMetaTags()->jsonSerialize(), -6),
);

siteTagsAssertSame('a value is escaped', '<title>Home</title>' . "\n" . '<meta name="a&quot;" content="&lt;b&gt;">', (new MetaTagsHtmlRenderer())->render(new MetaTagsDTO('Home', null, null, '', siteVerifications: [['name' => 'a"', 'content' => '<b>']])));

foreach ([['google-site-verification', ' '], ['google-site-verification', "\u{200B}"], ['', 'abc'], ['google-site-verification', '<meta name="google-site-verification" content="abc">'], ['a"b', 'abc']] as [$name, $token]) {
    try {
        $page()->siteVerification($name, $token);
        siteTagsAssertSame("rejects {$name} {$token}", 'an exception', 'no exception');
    } catch (SeoInvalidArgumentException) {
    }
}

echo "Fluent SEO builder site tag tests passed\n";
