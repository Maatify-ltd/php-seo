<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\DTO\SeoPagePayloadDTO;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

/*
 * The hreflang links of a page are part of its head, whichever object builds the page.
 */

function pageHreflangAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

function pageHreflangCount(string $html): int
{
    return substr_count($html, '<link rel="alternate" hreflang="');
}

$links = ['en' => 'https://example.com/en?a=1&b=2', 'AR-eg' => 'https://example.com/ar', 'x-default' => 'https://example.com/en'];
$expected = '<title>Shoes</title>' . "\n"
    . '<meta name="robots" content="index,follow">' . "\n"
    . '<link rel="alternate" hreflang="en" href="https://example.com/en?a=1&amp;b=2">' . "\n"
    . '<link rel="alternate" hreflang="ar-EG" href="https://example.com/ar">' . "\n"
    . '<link rel="alternate" hreflang="x-default" href="https://example.com/en">';

$page = (new FluentSeoBuilder())->title('Shoes')->withoutSocialDefaults()->hreflangLinks($links);
pageHreflangAssertSame('hreflangLinks()', $expected, $page->render());
pageHreflangAssertSame('the meta section', $expected, $page->renderDto()->metaHtml);
pageHreflangAssertSame('the payload', $expected, (new SeoHeadHtmlRenderer())->renderPayload($page->buildPayload()));
pageHreflangAssertSame('the payload keys', '[{"hreflang":"ar-EG","url":"https://example.com/ar"}]', json_encode((new FluentSeoBuilder())->title('Shoes')->hreflang('ar-EG', 'https://example.com/ar')->buildPayload()->jsonSerialize()['hreflang_links'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

$one = (new FluentSeoBuilder())->title('Shoes')->withoutSocialDefaults();
foreach ($links as $code => $url) {
    $one->hreflang($code, 'https://example.com/old')->hreflang($code, $url);
}
pageHreflangAssertSame('a later URL replaces the first', $expected, $one->render());

$copy = clone $page;
$copy->hreflang('fr', 'https://example.com/fr');
pageHreflangAssertSame('a clone has its own links', [3, 4], [pageHreflangCount($page->render()), pageHreflangCount($copy->render())]);

$preset = SeoPagePresetFactory::home('Shoes', null, ['hreflang' => $links]);
pageHreflangAssertSame('a preset', [3, 3], [pageHreflangCount($preset->html), count($preset->hreflangLinks)]);
$list = SeoPagePresetFactory::home('Shoes', null, ['hreflang' => [new HreflangLinkDTO('en', 'https://example.com/en'), ['hreflang' => 'ar', 'url' => 'https://example.com/ar']]]);
pageHreflangAssertSame('a list in a preset', 2, pageHreflangCount($list->html));
pageHreflangAssertSame('no option', 0, pageHreflangCount(SeoPagePresetFactory::home('Shoes')->html));

$command = new RenderSeoPageCommand('page', '1', 1, 'Shoes', null, hreflangLinks: $links);
pageHreflangAssertSame('the page command accepts the same array', array_map(static fn(HreflangLinkDTO $link): array => $link->toArray(), $page->buildPayload()->hreflangLinks), array_map(static fn(HreflangLinkDTO $link): array => $link->toArray(), $command->hreflangLinks));
pageHreflangAssertSame('and so does the payload', 3, count((new SeoPagePayloadDTO($page->buildMetaTags(), hreflangLinks: $links))->hreflangLinks));

foreach ([
    'a wrong link in the page command' => static fn() => new RenderSeoPageCommand('page', '1', 1, 'Shoes', null, hreflangLinks: ['https://example.com/ar']),
    'a string option' => static fn() => SeoPagePresetFactory::home('Shoes', null, ['hreflang' => 'ar']),
    'a relative URL in a preset' => static fn() => SeoPagePresetFactory::home('Shoes', null, ['hreflang' => ['ar' => '/ar']]),
    'a relative URL in the builder' => static fn() => (new FluentSeoBuilder())->hreflang('ar', '/ar'),
] as $label => $call) {
    try {
        $call();
        pageHreflangAssertSame($label, 'an exception', 'no exception');
    } catch (SeoInvalidArgumentException) {
    }
}

echo "Page hreflang links tests passed\n";
