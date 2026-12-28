<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\IndexNow\DTO\IndexNowRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateStatisticsDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateStatusListResultDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateStatusResultDTO;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;

/* Every DTO can be written as JSON, with all of its values. */

function dtoJsonAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

$missing = [];
$count = 0;
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/src', FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file instanceof SplFileInfo || !str_ends_with($file->getFilename(), 'DTO.php')) {
        continue;
    }
    $class = 'Maatify\\Seo\\' . str_replace('/', '\\', substr($file->getPathname(), strlen(dirname(__DIR__) . '/src/'), -4));
    if (!class_exists($class)) {
        $missing[] = $class;
        continue;
    }
    $count++;
    $reflection = new ReflectionClass($class);
    if (!$reflection->implementsInterface(JsonSerializable::class) || !$reflection->isReadOnly() || !$reflection->isFinal()) {
        $missing[] = $class;
    }
}
dtoJsonAssertSame('every DTO is final, readonly, and has JSON', [], $missing);
dtoJsonAssertSame('the DTOs were found', true, $count > 70);

$list = new MerchantCenterAggregateStatusListResultDTO([
    new MerchantCenterAggregateStatusResultDTO('accounts/1/aggregateProductStatuses/x', 'SHOPPING_ADS', 'EG', new MerchantCenterAggregateStatisticsDTO('5', '1', '0', '2'), []),
], null);
dtoJsonAssertSame('nested results', [
    'statuses' => [[
        'name' => 'accounts/1/aggregateProductStatuses/x',
        'reporting_context' => 'SHOPPING_ADS',
        'country' => 'EG',
        'stats' => ['active_count' => '5', 'pending_count' => '1', 'disapproved_count' => '0', 'expiring_count' => '2'],
        'item_level_issues' => [],
    ]],
    'next_page_token' => null,
], json_decode(json_encode($list, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));

$robots = json_encode(new RobotsTxtDTO([new RobotsRuleDTO('*', disallow: ['/admin'])], ['https://example.com/sitemap.xml']), JSON_THROW_ON_ERROR);
dtoJsonAssertSame('a robots file', true, str_contains($robots, '"user_agent":"*"') && str_contains($robots, '"sitemaps":["https:\/\/example.com\/sitemap.xml"]'));

$request = new IndexNowRequestDTO('https://api.indexnow.org/indexnow', 'example.com', 'a1b2c3d4e5f6', ['https://example.com/a']);
dtoJsonAssertSame('the key stays out of the JSON', false, str_contains(json_encode($request, JSON_THROW_ON_ERROR), 'a1b2c3d4e5f6'));
dtoJsonAssertSame('the request body has the key', 'a1b2c3d4e5f6', $request->toRequestBody()['key']);

echo "DTO JSON tests passed\n";
