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
$compared = 0;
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
        continue;
    }

    // A schema object writes the names of Schema.org, and the request below hides its key.
    if (str_starts_with($class, 'Maatify\\Seo\\JsonLd\\') || $class === IndexNowRequestDTO::class) {
        continue;
    }

    // Each property with one value gets its own, and the JSON must have it under the same name.
    $dto = $reflection->newInstanceWithoutConstructor();
    $expected = [];
    foreach ($reflection->getProperties(ReflectionProperty::IS_PUBLIC) as $index => $property) {
        $type = $property->getType();
        $name = $type instanceof ReflectionNamedType ? $type->getName() : '';
        $value = match ($name) {
            'string' => 'value ' . $index,
            'int' => 1000 + $index,
            'float' => 1000.5 + $index,
            'bool' => $index % 2 === 0,
            'array' => [],
            default => null,
        };
        if ($value === null && $type?->allowsNull() !== true) {
            // It holds another object, so its JSON is checked where it is used.
            continue 2;
        }
        (static function () use ($dto, $property, $value): void {
            $dto->{$property->getName()} = $value;
        })->bindTo(null, $class)();
        $expected[strtolower($property->getName())] = $value;
    }
    $actual = [];
    foreach ($dto instanceof JsonSerializable ? (array) $dto->jsonSerialize() : [] as $name => $value) {
        // The rows of an export are one level deeper.
        $actual += $name === 'data' && is_array($value) ? array_combine(array_map(static fn(int|string $key): string => str_replace('_', '', (string) $key), array_keys($value)), $value) : [strtolower(str_replace('_', '', (string) $name)) => $value];
    }
    ksort($expected);
    ksort($actual);
    dtoJsonAssertSame("the values of {$class}", $expected, $actual);
    $compared++;
}
dtoJsonAssertSame('every DTO is final, readonly, and has JSON', [], $missing);
dtoJsonAssertSame('the DTOs were found and compared', true, $count > 70 && $compared > 50);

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

$request = new IndexNowRequestDTO('https://api.indexnow.org/indexnow', 'example.com', 'a1b2c3d4e5f6', ['https://example.com/a'], 'https://example.com/a1b2c3d4e5f6.txt');
dtoJsonAssertSame('the key stays out of the JSON', false, str_contains(json_encode($request, JSON_THROW_ON_ERROR), 'a1b2c3d4e5f6'));
dtoJsonAssertSame('the other values stay', ['endpoint' => 'https://api.indexnow.org/indexnow', 'host' => 'example.com', 'urls' => ['https://example.com/a'], 'key_location' => 'https://example.com/[key].txt'], $request->jsonSerialize());
dtoJsonAssertSame('the request body has the key', 'a1b2c3d4e5f6', $request->toRequestBody()['key']);

echo "DTO JSON tests passed\n";
