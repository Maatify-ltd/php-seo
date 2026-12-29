<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\SearchConsole\Contract\SearchConsoleAnalyticsTransportInterface;
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleAnalyticsFilterCriteria;
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleAnalyticsCriteria;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleInvalidRequestException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleMalformedResponseException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleTransportException;
use Maatify\Seo\SearchConsole\Service\SearchConsoleAnalyticsService;

/*
 * The Search Analytics request and response mapping.
 * The payloads in this file are SYNTHETIC_CONTRACT_CASE: they follow the Google reference.
 * The sanitized Google responses, with their provenance and limits, are in Fixtures/SearchConsole/search-analytics.json.
 */

function analyticsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

final class AnalyticsTestTransport implements SearchConsoleAnalyticsTransportInterface
{
    public ?SearchConsoleAnalyticsCriteria $request = null;

    /** @param array<string, mixed> $body */
    public function __construct(private readonly array $body = [], private readonly int $status = 200) {}

    public function query(SearchConsoleAnalyticsCriteria $request): SearchConsoleTransportResponseDTO
    {
        $this->request = $request;

        return new SearchConsoleTransportResponseDTO($this->status, $this->body);
    }
}

/** @param array<string, mixed> $values */
function analyticsRequest(array $values = []): SearchConsoleAnalyticsCriteria
{
    return (new ReflectionClass(SearchConsoleAnalyticsCriteria::class))->newInstanceArgs(['siteUrl' => 'https://example.com/', 'startDate' => '2026-12-01', 'endDate' => '2026-12-07', ...$values]);
}

/** @param array<string, mixed> $values */
function analyticsRejected(array $values): string
{
    $transport = new AnalyticsTestTransport();
    try {
        (new SearchConsoleAnalyticsService($transport))->query(analyticsRequest($values));
    } catch (SearchConsoleInvalidRequestException $exception) {
        analyticsAssertSame('nothing was sent', null, $transport->request);

        return preg_match('/\[(.*?)]/', $exception->getMessage(), $matches) === 1 ? $matches[1] : '';
    }

    return 'accepted';
}

/** @param array<string, mixed> $body */
function analyticsMalformed(array $body): string
{
    try {
        (new SearchConsoleAnalyticsService(new AnalyticsTestTransport($body)))->query(analyticsRequest(['dimensions' => ['query']]));
    } catch (SearchConsoleMalformedResponseException $exception) {
        return preg_match('/\[(.*?)]/', $exception->getMessage(), $matches) === 1 ? $matches[1] : '';
    }

    return 'accepted';
}

analyticsAssertSame('the shortest body', ['startDate' => '2026-12-01', 'endDate' => '2026-12-07'], analyticsRequest()->toRequestBody());
analyticsAssertSame('the full body', [
    'startDate' => '2026-12-01',
    'endDate' => '2026-12-07',
    'dimensions' => ['query', 'page'],
    'dimensionFilterGroups' => [['groupType' => 'and', 'filters' => [
        ['dimension' => 'country', 'operator' => 'equals', 'expression' => 'egy'],
        ['dimension' => 'query', 'operator' => 'notContains', 'expression' => 'example'],
    ]]],
    'type' => 'image',
    'rowLimit' => 25000,
    'startRow' => 0,
    'dataState' => 'all',
    'aggregationType' => 'byPage',
    'scope' => 'overall',
], analyticsRequest([
    'dimensions' => ['query', 'page'],
    'filters' => [new SearchConsoleAnalyticsFilterCriteria('country', 'egy'), new SearchConsoleAnalyticsFilterCriteria('query', 'example', 'notContains')],
    'type' => 'image',
    'rowLimit' => 25000,
    'startRow' => 0,
    'dataState' => 'all',
    'aggregationType' => 'byPage',
    'scope' => 'overall',
])->toRequestBody());

$transport = new AnalyticsTestTransport([
    'rows' => [
        ['keys' => ['red shoes', '2026-12-01'], 'clicks' => 12, 'impressions' => 300.0, 'ctr' => 0.04, 'position' => 3.5],
        ['keys' => ['blue shoes', '2026-12-02'], 'impressions' => 9],
    ],
    'responseAggregationType' => 'byProperty',
    'metadata' => ['first_incomplete_date' => '2026-12-06', 'first_incomplete_hour' => '2026-12-06T01:00:00-08:00'],
]);
$request = analyticsRequest(['dimensions' => ['query', 'date']]);
$result = (new SearchConsoleAnalyticsService($transport))->query($request);
analyticsAssertSame('the transport gets the request', $request, $transport->request);
analyticsAssertSame('the mapped result', [
    'provider_identity' => 'Google Search Console',
    'rows' => [
        ['keys' => ['query' => 'red shoes', 'date' => '2026-12-01'], 'clicks' => 12.0, 'impressions' => 300.0, 'ctr' => 0.04, 'position' => 3.5],
        ['keys' => ['query' => 'blue shoes', 'date' => '2026-12-02'], 'clicks' => 0.0, 'impressions' => 9.0, 'ctr' => 0.0, 'position' => null],
    ],
    'response_aggregation_type' => 'byProperty',
    'first_incomplete_date' => '2026-12-06',
    'first_incomplete_hour' => '2026-12-06T01:00:00-08:00',
], $result->jsonSerialize());

$camelCase = (new SearchConsoleAnalyticsService(new AnalyticsTestTransport(['metadata' => ['firstIncompleteDate' => '2026-12-06', 'firstIncompleteHour' => '2026-12-06T01:00:00-08:00']])))->query(analyticsRequest());
analyticsAssertSame('no rows, and the other spelling of the metadata', [[], '2026-12-06', '2026-12-06T01:00:00-08:00'], [$camelCase->rows, $camelCase->firstIncompleteDate, $camelCase->firstIncompleteHour]);
$total = (new SearchConsoleAnalyticsService(new AnalyticsTestTransport(['rows' => [['clicks' => 1, 'impressions' => 2, 'ctr' => 0.5, 'position' => 1]]])))->query(analyticsRequest());
analyticsAssertSame('one row without dimensions', [[], 1.0], [$total->rows[0]->keys, $total->rows[0]->clicks]);

foreach (['https://example.com/', 'sc-domain:example.com', 'sc-creator-profile:tiktok.com/user/xyz'] as $siteUrl) {
    analyticsAssertSame("accepts {$siteUrl}", 'accepted', analyticsRejected(['siteUrl' => $siteUrl]));
}
analyticsAssertSame('accepts one day', 'accepted', analyticsRejected(['startDate' => '2028-02-29', 'endDate' => '2028-02-29', 'rowLimit' => 1]));
analyticsAssertSame('accepts a filter for a space', 'accepted', analyticsRejected(['filters' => [new SearchConsoleAnalyticsFilterCriteria('query', ' ', 'contains')]]));
foreach ([
    ['siteUrl', ['siteUrl' => 'https://example.com']],
    ['siteUrl', ['siteUrl' => '']],
    ['siteUrl', ['siteUrl' => 'sc-creator-profile:']],
    ['startDate', ['startDate' => '2026-02-29']],
    ['startDate', ['startDate' => '2026-12-1']],
    ['endDate', ['endDate' => "2026-12-07\n"]],
    ['endDate', ['endDate' => '2026-11-30']],
    ['dimensions', ['dimensions' => ['query', 'page', 'query']]],
    ['dimensions', ['dimensions' => ['a' => 'query']]],
    ['dimensions.1', ['dimensions' => ['query', ' ']]],
    ['dimensions.0', ['dimensions' => [1]]],
    ['filters.0', ['filters' => [['dimension' => 'query']]]],
    ['filters', ['filters' => ['a' => new SearchConsoleAnalyticsFilterCriteria('query', 'a')]]],
    ['filters.0.dimension', ['filters' => [new SearchConsoleAnalyticsFilterCriteria('', 'a')]]],
    ['filters.0.expression', ['filters' => [new SearchConsoleAnalyticsFilterCriteria('query', '')]]],
    ['filters.0.operator', ['filters' => [new SearchConsoleAnalyticsFilterCriteria('query', 'a', '')]]],
    ['type', ['type' => '']],
    ['dataState', ['dataState' => ' ']],
    ['aggregationType', ['aggregationType' => '']],
    ['scope', ['scope' => '']],
    ['rowLimit', ['rowLimit' => 0]],
    ['rowLimit', ['rowLimit' => 25001]],
    ['startRow', ['startRow' => -1]],
    ['startRow', ['startRow' => 2147483648]],
] as [$field, $values]) {
    analyticsAssertSame('rejects ' . json_encode($values), $field, analyticsRejected($values));
}

foreach ([
    ['rows', ['rows' => ['a' => 1]]],
    ['rows.0', ['rows' => ['text']]],
    ['rows.0', ['rows' => [['a']]]],
    ['error', ['error' => ['code' => 500]]],
    ['rows.0.keys', ['rows' => [['clicks' => 1]]]],
    ['rows.0.keys', ['rows' => [['keys' => ['a', 'b']]]]],
    ['rows.0.keys.0', ['rows' => [['keys' => [1]]]]],
    ['rows.0.clicks', ['rows' => [['keys' => ['a'], 'clicks' => '1']]]],
    ['rows.0.position', ['rows' => [['keys' => ['a'], 'position' => []]]]],
    ['metadata', ['metadata' => 'text']],
    ['metadata.firstIncompleteDate', ['metadata' => ['first_incomplete_date' => 1]]],
    ['responseAggregationType', ['responseAggregationType' => 1]],
] as [$path, $body]) {
    analyticsAssertSame('malformed ' . json_encode($body), $path, analyticsMalformed($body));
}

try {
    (new SearchConsoleAnalyticsService(new AnalyticsTestTransport(['error' => ['errors' => [['reason' => 'quotaExceeded']]]], 429)))->query(analyticsRequest());
    analyticsAssertSame('a failed response', 'an exception', 'no exception');
} catch (SearchConsoleTransportException $exception) {
    analyticsAssertSame('a failed response', [429, true, 'quotaExceeded'], [$exception->httpStatus, $exception->isRetryable(), $exception->getMeta()['provider_reason'] ?? null]);
}

// The transport gets the property that was validated, without the spaces around it.
$padded = new AnalyticsTestTransport();
$values = ['dimensions' => ['query'], 'filters' => [new SearchConsoleAnalyticsFilterCriteria('query', 'a')], 'type' => 'web', 'rowLimit' => 10, 'startRow' => 5, 'dataState' => 'all', 'aggregationType' => 'auto'];
(new SearchConsoleAnalyticsService($padded))->query(analyticsRequest(['siteUrl' => ' sc-domain:example.com ', ...$values]));
$expected = analyticsRequest(['siteUrl' => 'sc-domain:example.com', ...$values]);
analyticsAssertSame('only the property is trimmed', true, $padded->request == $expected);

$clean = analyticsRequest();
$passed = new AnalyticsTestTransport();
(new SearchConsoleAnalyticsService($passed))->query($clean);
analyticsAssertSame('an unchanged request is passed as is', true, $passed->request === $clean);

/**
 * @var array{
 *     provenance: array{source_kind: string, contains_real_secrets: bool},
 *     cases: array<string, array{
 *         request: array{
 *             startDate: string, endDate: string, dimensions: list<string>, type?: string, rowLimit?: int, startRow?: int,
 *             dataState?: string, aggregationType?: string, scope?: string,
 *             dimensionFilterGroups?: list<array{filters: list<array{dimension: string, operator: string, expression: string}>}>
 *         },
 *         body: array{
 *             rows?: list<array{keys: list<string>, clicks: int, impressions: int, ctr: int|float, position: int|float}>,
 *             responseAggregationType: string,
 *             metadata?: array{firstIncompleteDate?: string, firstIncompleteHour?: string}
 *         }
 *     }>
 * } $fixture
 */
$fixture = json_decode((string) file_get_contents(__DIR__ . '/Fixtures/SearchConsole/search-analytics.json'), true, 512, JSON_THROW_ON_ERROR);
analyticsAssertSame('the source of the fixture', ['REAL_PROVIDER_CAPTURE', false], [$fixture['provenance']['source_kind'], $fixture['provenance']['contains_real_secrets']]);
preg_match_all('~(?:[a-z0-9_-]+\.)+[a-z][a-z0-9-]+~i', rawurldecode(json_encode($fixture['cases'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), $domains);
analyticsAssertSame('placeholder domains only', ['www.example.com'], array_values(array_unique($domains[0])));
analyticsAssertSame('the cases of the fixture', ['fresh_days', 'hours', 'filtered_pages', 'nothing_found'], array_keys($fixture['cases']));

foreach ($fixture['cases'] as $name => ['request' => $sent, 'body' => $body]) {
    $filters = array_map(
        static fn(array $filter): SearchConsoleAnalyticsFilterCriteria => new SearchConsoleAnalyticsFilterCriteria($filter['dimension'], $filter['expression'], $filter['operator']),
        $sent['dimensionFilterGroups'][0]['filters'] ?? [],
    );
    $request = analyticsRequest(['siteUrl' => 'sc-domain:example.com', 'filters' => $filters, ...array_diff_key($sent, ['dimensionFilterGroups' => true])]);
    analyticsAssertSame("{$name}: the request that Google accepted", $sent, $request->toRequestBody());
    analyticsAssertSame("{$name}: the mapped result", [
        'provider_identity' => 'Google Search Console',
        'rows' => array_map(static fn(array $row): array => [
            'keys' => array_combine($sent['dimensions'], $row['keys']),
            'clicks' => (float) $row['clicks'],
            'impressions' => (float) $row['impressions'],
            'ctr' => (float) $row['ctr'],
            'position' => (float) $row['position'],
        ], $body['rows'] ?? []),
        'response_aggregation_type' => $body['responseAggregationType'],
        'first_incomplete_date' => $body['metadata']['firstIncompleteDate'] ?? null,
        'first_incomplete_hour' => $body['metadata']['firstIncompleteHour'] ?? null,
    ], (new SearchConsoleAnalyticsService(new AnalyticsTestTransport($body)))->query($request)->jsonSerialize());
}

echo "Search Console analytics tests passed\n";
