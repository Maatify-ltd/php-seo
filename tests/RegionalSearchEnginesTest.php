<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\Service\GoogleRobotsTxtValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function regionalAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAILED {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

function regionalRefuses(string $label, string $field, callable $call): void
{
    $message = 'no exception';
    try {
        $call();
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    regionalAssertSame("{$label}: {$message}", true, str_contains($message, $field));
}

/**
 * @param array<string, mixed> $product
 * @return array<string, string> the tags that are only for Pinterest
 */
function regionalPinterestTags(array $product): array
{
    $tags = array_column(EcommerceSeoPresetFactory::productDetail('Mug', null, ['name' => 'Mug', ...$product])->socialTags, 'content', 'name');

    return array_intersect_key($tags, array_flip(['og:brand', 'og:availability', 'og:price:standard_amount', 'og:price:start_date', 'og:price:end_date']));
}

// The guides show the code and its output.
ob_start();
require __DIR__ . '/../examples/regional-search-engines.php';
[$robots, $page] = explode("\n\n<title>", trim((string) ob_get_clean()));
$guide = (string) file_get_contents(__DIR__ . '/../docs/guides/usage/regional-search-engines.md');
$example = (string) file_get_contents(__DIR__ . '/../examples/regional-search-engines.php');
$code = trim((string) substr($example, (int) strpos($example, 'use Maatify')));
foreach (["```php\n{$code}\n```", "```text\n{$robots}\n```", "```html\n<title>{$page}\n```"] as $part) {
    regionalAssertSame("the guide shows {$part}", true, str_contains($guide, $part));
}
$input = new RobotsTxtValidationInputDTO($robots);
regionalAssertSame('Google', [], (new GoogleRobotsTxtValidator())->validate($input)->diagnostics);
regionalAssertSame('RFC 9309', [], (new Rfc9309RobotsValidator())->validate($input)->diagnostics);

// robots.txt
$render = static fn(RobotsTxtDTO $robotsTxt): string => (new RobotsTxtRenderer())->render($robotsTxt);
regionalAssertSame('only Clean-param', "# Shop\n\nClean-param: a\nClean-param: b&c[] /shop/*.php\n", $render(new RobotsTxtDTO(comments: ['Shop'], cleanParams: ['a', 'b&c[] /shop/*.php'])));
regionalAssertSame('the place of the lines', "User-agent: x\nCrawl-delay: 1\nRequest-rate: 9000/1d\nDisallow: /a\n\nClean-param: a\n\nSitemap: https://example.com/s.xml\n", $render(new RobotsTxtDTO(
    [new RobotsRuleDTO('x', [], ['/a'], 1, requestRate: '9000/1d')],
    ['https://example.com/s.xml'],
    cleanParams: ['a'],
)));
foreach (['1/30s', '100/15m', '400/1h', '1/30s 1800-1900', '1/30s 0000-2400'] as $rate) {
    regionalAssertSame("rate {$rate}", $rate, (new RobotsRuleDTO('x', requestRate: $rate))->requestRate);
}
foreach (['', '1', '1/30', '0/30s', '1/0s', '1/30 s', '1/30S', '1/30s 1800', '1/30s 2500-2600', '1/30s 1860-1900', "1/30s\n", "1/30s\nDisallow: /", "1/1s\nDisallow: /\nRequest-rate: 1/30s"] as $rate) {
    regionalRefuses('rate ' . json_encode($rate), 'requestRate', static fn() => new RobotsRuleDTO('x', requestRate: $rate));
}
regionalAssertSame('500 characters', 500, strlen(trim($render(new RobotsTxtDTO(cleanParams: [str_repeat('a', 487)])))));
foreach (['', ' ', 'a b', 'a  /b', 'a /b /c', '&a', 'a&', 'a&&b', '?a', 'a=1', '/shop/', 'a /b?c', 'a /b#c', 'a#', "a\n", "a\nDisallow: /", 'مرجع', 'a /متجر', str_repeat('a', 488)] as $rule) {
    regionalRefuses('Clean-param ' . json_encode($rule), 'cleanParam 0', static fn() => new RobotsTxtDTO(cleanParams: [$rule]));
}

// The page check
$codes = static function (string $robots, string $crawler, string|MetaRobotsBuilder $rules): array {
    $seo = (new FluentSeoBuilder())->title('Offers for other countries')->description(str_repeat('Good offers. ', 6))
        ->canonical('https://example.com/a')->openGraphImage('https://example.com/a.jpg')->robots($robots)->crawlerRobots($crawler, $rules);
    $issues = SeoMetaValidator::validate($seo)->issues;
    foreach ($issues as $issue) {
        regionalAssertSame('severity and field', ['warning', "crawlerRobots.{$crawler}"], [$issue->severity, $issue->field]);
    }

    return array_map(static fn(object $issue): string => $issue->code, $issues);
};
foreach ([
    ['index, follow', 'yandex', 'noindex', ['yandex_robots_conflict']],
    ['index, follow', 'Yandex', 'NOINDEX', ['yandex_robots_conflict']],
    ['all', 'yandex', 'none', ['yandex_robots_conflict', 'yandex_robots_conflict']],
    ['index, follow', 'yandex', (new MetaRobotsBuilder())->noindex(), ['yandex_robots_conflict']],
    ['follow', 'yandex', 'noindex', []],
    ['max-image-preview:large', 'yandex', 'none', []],
    ['noindex', 'yandex', 'index', []],
    ['index, follow', 'yandex', 'noarchive, archive', []],
    ['index, follow', 'bingbot', 'noindex', []],
    ['index, follow', 'seznambot', 'noindex', ['seznambot_rule_unsupported']],
    ['index, follow', 'seznambot', 'none', ['seznambot_rule_unsupported', 'seznambot_rule_unsupported']],
    ['index, follow', 'seznambot', 'nofollow', ['seznambot_rule_unsupported']],
    ['nofollow', 'seznambot', 'follow', ['seznambot_rule_unsupported']],
    ['noindex', 'SeznamBot', 'all', ['seznambot_rule_unsupported']],
    ['noindex', 'seznambot', 'noindex', []],
    ['none', 'seznambot', 'nosnippet', []],
    ['none', 'seznambot', 'noindex, nofollow', []],
    ['index, follow', 'seznambot', 'index', []],
    ['index, follow', 'Pinterest', 'nopin', []],
    ['index, follow', 'seznambot', 'nosnippet, nofeaturedsnippet', []],
    ['index, follow', 'pinterest', 'nopin', []],
    ['index, follow', 'bingbot', 'nopin', ['robots_unknown_directive']],
    ['index, follow', 'pinterest', 'nofeaturedsnippet', ['robots_unknown_directive']],
] as [$general, $crawler, $rules, $expected]) {
    regionalAssertSame("{$general} with {$crawler} {$rules}", $expected, $codes($general, $crawler, $rules));
}
$codesOfArray = array_map(
    static fn(object $issue): string => $issue->code,
    SeoMetaValidator::validate(['title' => 'Offers for other countries', 'robots' => 'index', 'crawlerRobots' => ['yandex' => 'noindex']])->issues,
);
regionalAssertSame('the option of a preset', true, in_array('yandex_robots_conflict', $codesOfArray, true));

$message = SeoMetaValidator::validate(['title' => 'Offers for other countries', 'robots' => 'index', 'crawlerRobots' => ['seznambot' => 'noindex']])->issues;
$message = implode(' ', array_map(static fn(object $issue): string => $issue->code === 'seznambot_rule_unsupported' ? $issue->message : '', $message));
regionalAssertSame('the message names the rule and warns about Google', [true, true], [str_contains($message, 'ignores noindex in'), str_contains($message, 'only if you want it for every crawler, Google too')]);

// Pinterest
$pinterest = (string) file_get_contents(__DIR__ . '/../docs/guides/usage/pinterest.md');
$tags = (new OpenGraphBuilder())
    ->setTitle('Blue Shirt')
    ->setType('product')
    ->setProductBrand('Example')
    ->setProductAvailability('in stock')
    ->setProductPrice('15.00', 'USD')
    ->setProductSalePrice('10.00', 'USD', '2027-11-20T08:00+00:00', '2027-11-30T23:59+00:00')
    ->toHtml();
regionalAssertSame('the guide shows the tags', true, str_contains($pinterest, "```html\n{$tags}\n```"));

$sale = ['brand' => 'Acme', 'price' => '15.00', 'currency' => 'USD', 'salePrice' => '10', 'salePriceStart' => '2027-11-20T08:00Z', 'salePriceEnd' => '2027-11-30T23:59Z'];
regionalAssertSame('a sale', [
    'og:brand' => 'Acme',
    'og:price:standard_amount' => '15.00',
    'og:price:start_date' => '2027-11-20T08:00+00:00',
    'og:price:end_date' => '2027-11-30T23:59+00:00',
], regionalPinterestTags($sale));
regionalAssertSame('no sale', ['og:brand' => 'Acme'], regionalPinterestTags([...$sale, 'salePrice' => 0]));
foreach (['InStock' => 'instock', 'OutOfStock' => 'out of stock', 'PreOrder' => 'preorder', 'BackOrder' => 'backorder', 'Discontinued' => 'discontinued', 'InStoreOnly' => null] as $schema => $word) {
    regionalAssertSame("availability {$schema}", $word, regionalPinterestTags(['availability' => $schema])['og:availability'] ?? null);
}

echo "Regional search engines and Pinterest tests passed\n";
