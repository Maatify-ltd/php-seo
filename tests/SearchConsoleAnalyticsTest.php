<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\SearchConsole\Contract\SearchConsoleAnalyticsTransportInterface;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleAnalyticsFilterDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleAnalyticsRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleInvalidRequestException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleMalformedResponseException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleTransportException;
use Maatify\Seo\SearchConsole\Service\SearchConsoleAnalyticsService;

/*
 * The Search Analytics request and response mapping.
 * The payloads are SYNTHETIC_CONTRACT_CASE: they follow the Google reference, and no captured response is recorded.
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
    public ?SearchConsoleAnalyticsRequestDTO $request = null;

    /** @param array<string, mixed> $body */
    public function __construct(private readonly array $body = [], private readonly int $status = 200) {}

    public function query(SearchConsoleAnalyticsRequestDTO $request): SearchConsoleTransportResponseDTO
    {
        $this->request = $request;

        return new SearchConsoleTransportResponseDTO($this->status, $this->body);
    }
}

/** @param array<string, mixed> $values */
function analyticsRequest(array $values = []): SearchConsoleAnalyticsRequestDTO
{
    /** @phpstan-ignore argument.type */
    return new SearchConsoleAnalyticsRequestDTO(...['siteUrl' => 'https://example.com/', 'startDate' => '2026-12-01', 'endDate' => '2026-12-07', ...$values]);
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
    'filters' => [new SearchConsoleAnalyticsFilterDTO('country', 'egy'), new SearchConsoleAnalyticsFilterDTO('query', 'example', 'notContains')],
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
analyticsAssertSame('accepts a filter for a space', 'accepted', analyticsRejected(['filters' => [new SearchConsoleAnalyticsFilterDTO('query', ' ', 'contains')]]));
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
    ['filters', ['filters' => ['a' => new SearchConsoleAnalyticsFilterDTO('query', 'a')]]],
    ['filters.0.dimension', ['filters' => [new SearchConsoleAnalyticsFilterDTO('', 'a')]]],
    ['filters.0.expression', ['filters' => [new SearchConsoleAnalyticsFilterDTO('query', '')]]],
    ['filters.0.operator', ['filters' => [new SearchConsoleAnalyticsFilterDTO('query', 'a', '')]]],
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

echo "Search Console analytics tests passed\n";
