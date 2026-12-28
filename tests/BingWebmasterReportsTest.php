<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Exceptions\Enum\ErrorCategoryEnum;
use Maatify\Exceptions\Enum\ErrorCodeEnum;
use Maatify\Seo\BingWebmaster\Contract\BingWebmasterTransportInterface;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterRequestDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterTransportResponseDTO;
use Maatify\Seo\BingWebmaster\Enum\BingWebmasterCrawlIssueEnum;
use Maatify\Seo\BingWebmaster\Exception\BingWebmasterException;
use Maatify\Seo\BingWebmaster\Exception\BingWebmasterInvalidRequestException;
use Maatify\Seo\BingWebmaster\Exception\BingWebmasterMalformedResponseException;
use Maatify\Seo\BingWebmaster\Exception\BingWebmasterTransportException;
use Maatify\Seo\BingWebmaster\Service\BingWebmasterReportService;
use Maatify\Seo\Exception\SeoExceptionInterface;

/*
 * The request, response, and error mapping of the Bing Webmaster API.
 * The bodies in $samples and the InvalidApiKey error are OFFICIAL_PROVIDER_EXAMPLE, from the JSON samples of Microsoft at
 * https://learn.microsoft.com/en-us/dotnet/api/microsoft.bing.webmaster.api.interfaces.iwebmasterapi and
 * https://learn.microsoft.com/en-us/bingwebmaster/getting-started, read on 2026-12-28.
 * The other bodies are SYNTHETIC_CONTRACT_CASE. contains_real_secrets = false. No body comes from a real account.
 */

function bingReportsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

final class BingReportsTestTransport implements BingWebmasterTransportInterface
{
    public ?BingWebmasterRequestDTO $request = null;

    /** @param array<string, mixed> $body */
    public function __construct(private readonly array $body = [], private readonly int $status = 200) {}

    public function get(BingWebmasterRequestDTO $request): BingWebmasterTransportResponseDTO
    {
        $this->request = $request;

        return new BingWebmasterTransportResponseDTO($this->status, $this->body);
    }
}

/** @return list<JsonSerializable> */
function bingReport(string $report, BingReportsTestTransport $transport, string $siteUrl = 'http://example.com'): array
{
    $service = new BingWebmasterReportService($transport);

    return match ($report) {
        'queries' => $service->queries($siteUrl),
        'pages' => $service->pages($siteUrl),
        'traffic' => $service->traffic($siteUrl),
        'crawlStats' => $service->crawlStats($siteUrl),
        default => $service->crawlIssues($siteUrl),
    };
}

/** @param array<string, mixed> $body */
function bingMalformed(string $report, array $body): string
{
    try {
        bingReport($report, new BingReportsTestTransport($body));
    } catch (BingWebmasterMalformedResponseException $exception) {
        return $exception->getMessage();
    }

    return 'accepted';
}

$search = ['__type' => 'QueryStats:#Microsoft.Bing.Webmaster.Api', 'AvgClickPosition' => 18, 'AvgImpressionPosition' => 17, 'Clicks' => 15, 'Date' => '/Date(1316156400000-0700)/', 'Impressions' => 100, 'Query' => 'query'];
$searchResult = ['name' => 'query', 'date' => '2011-09-16', 'clicks' => 15, 'impressions' => 100, 'average_click_position' => 18.0, 'average_impression_position' => 17.0];
$samples = [
    'queries' => ['GetQueryStats', $search, $searchResult],
    'pages' => ['GetPageStats', $search, $searchResult],
    'traffic' => [
        'GetRankAndTrafficStats',
        ['__type' => 'RankAndTrafficStats:#Microsoft.Bing.Webmaster.Api', 'Clicks' => 15, 'Date' => '/Date(1316156400000-0700)/', 'Impressions' => 100],
        ['date' => '2011-09-16', 'clicks' => 15, 'impressions' => 100],
    ],
    'crawlStats' => [
        'GetCrawlStats',
        ['__type' => 'CrawlStats:#Microsoft.Bing.Webmaster.Api', 'AllOtherCodes' => 0, 'BlockedByRobotsTxt' => 0, 'Code2xx' => 9998, 'Code301' => 0, 'Code302' => 0, 'Code4xx' => 1, 'Code5xx' => 1, 'ContainsMalware' => 5, 'CrawlErrors' => 0, 'CrawledPages' => 0, 'Date' => '/Date(1316156400000-0700)/', 'InIndex' => 1000, 'InLinks' => 2048],
        ['date' => '2011-09-16', 'crawled_pages' => 0, 'pages_in_index' => 1000, 'inbound_links' => 2048, 'crawl_errors' => 0, 'status_2xx_pages' => 9998, 'status_301_pages' => 0, 'status_302_pages' => 0, 'status_4xx_pages' => 1, 'status_5xx_pages' => 1, 'other_status_pages' => 0, 'blocked_by_robots_txt' => 0, 'malware_pages' => 5, 'connection_timeouts' => null, 'dns_failures' => null],
    ],
    'crawlIssues' => [
        'GetCrawlIssues',
        ['__type' => 'UrlWithCrawlIssues:#Microsoft.Bing.Webmaster.Api', 'HttpCode' => 200, 'Issues' => 32, 'Url' => 'http://example.com/url1.htm', 'InLinks' => 10],
        ['url' => 'http://example.com/url1.htm', 'http_status' => 200, 'issues' => ['ContainsMalware'], 'issue_flags' => 32, 'inbound_links' => 10],
    ],
];

foreach ($samples as $report => [$method, $row, $expected]) {
    $transport = new BingReportsTestTransport(['d' => [$row]]);
    $result = bingReport($report, $transport);
    bingReportsAssertSame("{$report}: the sample of Microsoft", [$expected], array_map(static fn(JsonSerializable $item): mixed => $item->jsonSerialize(), $result));
    bingReportsAssertSame("{$report}: the address", "https://ssl.bing.com/webmaster/api.svc/json/{$method}?siteUrl=http%3A%2F%2Fexample.com", $transport->request?->url());
    bingReportsAssertSame("{$report}: no rows", [], bingReport($report, new BingReportsTestTransport(['d' => []])));

    // Each field is read from its own place, so a missing one or a wrong type names it.
    foreach ($row as $field => $value) {
        if ($field === '__type') {
            continue;
        }
        $without = $row;
        unset($without[$field]);
        foreach ([$without, [$field => [], ...$without], [$field => null, ...$without], [$field => is_int($value) ? (string) $value : 15, ...$without]] as $wrong) {
            bingReportsAssertSame("{$report}: a wrong {$field}", true, str_starts_with(bingMalformed($report, ['d' => [$row, $wrong]]), "Bing Webmaster response field [d.1.{$field}] is malformed: "));
        }
        if (is_int($value)) {
            $changed = bingReport($report, new BingReportsTestTransport(['d' => [[...$row, $field => 256]]]))[0]->jsonSerialize();
            bingReportsAssertSame("{$report}: {$field} is read", true, $changed !== $expected);
        }
    }
    foreach ([[], ['d' => null], ['d' => ['a' => $row]], ['ErrorCode' => 3, 'Message' => 'InvalidApiKey']] as $body) {
        bingReportsAssertSame("{$report}: no list", 'Bing Webmaster response field [d] is malformed: a list is required.', bingMalformed($report, $body));
    }
    bingReportsAssertSame("{$report}: no object", 'Bing Webmaster response field [d.0] is malformed: an object is required.', bingMalformed($report, ['d' => ['text']]));
}

// The crawl statistics have many numbers, so each one must reach its own name.
$numbers = array_combine(
    ['CrawledPages', 'InIndex', 'InLinks', 'CrawlErrors', 'Code2xx', 'Code301', 'Code302', 'Code4xx', 'Code5xx', 'AllOtherCodes', 'BlockedByRobotsTxt', 'ContainsMalware', 'ConnectionTimeout', 'DnsFailures'],
    range(1, 14),
);
bingReportsAssertSame(
    'the crawl statistics',
    ['date' => '2011-09-16', 'crawled_pages' => 1, 'pages_in_index' => 2, 'inbound_links' => 3, 'crawl_errors' => 4, 'status_2xx_pages' => 5, 'status_301_pages' => 6, 'status_302_pages' => 7, 'status_4xx_pages' => 8, 'status_5xx_pages' => 9, 'other_status_pages' => 10, 'blocked_by_robots_txt' => 11, 'malware_pages' => 12, 'connection_timeouts' => 13, 'dns_failures' => 14],
    bingReport('crawlStats', new BingReportsTestTransport(['d' => [['Date' => '/Date(1316156400000-0700)/', ...$numbers]]]))[0]->jsonSerialize(),
);

foreach (['ConnectionTimeout' => 'connection_timeouts', 'DnsFailures' => 'dns_failures'] as $field => $key) {
    foreach ([0, null] as $value) {
        $row = bingReport('crawlStats', new BingReportsTestTransport(['d' => [[...$samples['crawlStats'][1], $field => $value]]]))[0]->jsonSerialize();
        bingReportsAssertSame("{$field} is kept", [$key => $value], array_intersect_key((array) $row, [$key => true]));
    }
    bingReportsAssertSame("a wrong {$field}", "Bing Webmaster response field [d.0.{$field}] is malformed: a whole number is required.", bingMalformed('crawlStats', ['d' => [[...$samples['crawlStats'][1], $field => '1']]]));
}

// The date is the day in the time zone that Bing sends, whatever the time zone of the server is.
$dates = [
    '/Date(1316156400000)/' => '2011-09-16',
    '/Date(1316206800000)/' => '2011-09-16',
    '/Date(1293840000000)/' => '2011-01-01',
    '/Date(-86400000)/' => '1969-12-31',
    '/Date(1316152800000-0700)/' => '2011-09-15',
    '/Date(1316120400000+0530)/' => '2011-09-16',
    '/Date(0+0000)/' => '1970-01-01',
];
foreach (['UTC', 'Asia/Tokyo'] as $zone) {
    date_default_timezone_set($zone);
    foreach ($dates as $date => $day) {
        bingReportsAssertSame("{$date} in {$zone}", $day, (new BingWebmasterReportService(new BingReportsTestTransport(['d' => [['Clicks' => 1, 'Impressions' => 1, 'Date' => $date]]])))->traffic('http://example.com')[0]->date);
    }
}
foreach (['2011-09-16', '/Date(x)/', '/Date(1316156400000-9900)/', "/Date(1316156400000)/\n", 'x/Date(1316156400000)/', '/Date(1316156400000000)/'] as $date) {
    bingReportsAssertSame("the date {$date}", 'Bing Webmaster response field [d.0.Date] is malformed: a date such as /Date(1316156400000-0700)/ is required.', bingMalformed('traffic', ['d' => [['Clicks' => 1, 'Impressions' => 1, 'Date' => $date]]]));
}
// The live service sends -1 for a click position that it does not have, and dates without a time zone.
$live = bingReport('queries', new BingReportsTestTransport(['d' => [[...$search, 'AvgClickPosition' => -1, 'Date' => '/Date(1316131200000)/']]]))[0]->jsonSerialize();
bingReportsAssertSame('no click position', [...$searchResult, 'average_click_position' => null], $live);
// Only -1 means no click position. Every other value stays as Bing sends it.
foreach ([[0, 0, 0.0, 0.0], [-2, -1, -2.0, -1.0]] as [$click, $impression, $clickPosition, $impressionPosition]) {
    $row = bingReport('queries', new BingReportsTestTransport(['d' => [[...$search, 'AvgClickPosition' => $click, 'AvgImpressionPosition' => $impression]]]))[0]->jsonSerialize();
    bingReportsAssertSame("positions {$click} and {$impression}", [...$searchResult, 'average_click_position' => $clickPosition, 'average_impression_position' => $impressionPosition], $row);
}
// Microsoft documents whole positions. A fraction is accepted too.
bingReportsAssertSame('a position with a fraction', 3.5, (new BingWebmasterReportService(new BingReportsTestTransport(['d' => [[...$search, 'AvgClickPosition' => 3.5]]])))->queries('http://example.com')[0]->averageClickPosition);

// One number holds several problems. An unknown one stays in the number.
$issues = (new BingWebmasterReportService(new BingReportsTestTransport(['d' => [['HttpCode' => 404, 'Issues' => 4 + 64 + 1024, 'Url' => 'http://example.com/a', 'InLinks' => 0]]])))->crawlIssues('http://example.com');
bingReportsAssertSame('several problems', [BingWebmasterCrawlIssueEnum::Code4xx, BingWebmasterCrawlIssueEnum::ImportantUrlBlockedByRobotsTxt], $issues[0]->issues);
bingReportsAssertSame('the number of Bing', 1092, $issues[0]->issueFlags);
bingReportsAssertSame('no problem', [], BingWebmasterCrawlIssueEnum::fromFlags(0));
bingReportsAssertSame('every problem', ['Code301' => 1, 'Code302' => 2, 'Code4xx' => 4, 'Code5xx' => 8, 'BlockedByRobotsTxt' => 16, 'ContainsMalware' => 32, 'ImportantUrlBlockedByRobotsTxt' => 64, 'DnsErrors' => 128, 'TimeOutErrors' => 256], array_column(BingWebmasterCrawlIssueEnum::fromFlags(511), 'value', 'name'));

// The site.
$transport = new BingReportsTestTransport(['d' => []]);
bingReport('traffic', $transport, " https://example.com/a/?x=1&y=\u{0645} ");
bingReportsAssertSame('an encoded site', 'https://ssl.bing.com/webmaster/api.svc/json/GetRankAndTrafficStats?siteUrl=https%3A%2F%2Fexample.com%2Fa%2F%3Fx%3D1%26y%3D%D9%85', $transport->request?->url());
bingReport('traffic', $transport, 'https://example.com/~a%20b/');
bingReportsAssertSame('the site stays as given', 'https://ssl.bing.com/webmaster/api.svc/json/GetRankAndTrafficStats?siteUrl=https%3A%2F%2Fexample.com%2F~a%2520b%2F', $transport->request?->url());
bingReportsAssertSame('another 2xx status', [], bingReport('traffic', new BingReportsTestTransport(['d' => []], 299)));
foreach (['', 'example.com', 'sc-domain:example.com', 'ftp://example.com'] as $siteUrl) {
    $transport = new BingReportsTestTransport(['d' => []]);
    try {
        bingReport('queries', $transport, $siteUrl);
        $message = 'accepted';
    } catch (BingWebmasterInvalidRequestException $exception) {
        $message = $exception->getMessage();
        bingReportsAssertSame('a safe error', [true, 400, ErrorCodeEnum::INVALID_ARGUMENT, ErrorCategoryEnum::VALIDATION], [$exception->isSafe(), $exception->getHttpStatus(), $exception->getErrorCode(), $exception->getCategory()]);
    }
    bingReportsAssertSame("the site {$siteUrl}", 'Bing Webmaster request field [siteUrl] is invalid: an absolute HTTP or HTTPS URL is required.', $message);
    bingReportsAssertSame('nothing was sent', null, $transport->request);
}

// The errors.
$cases = [
    [400, ['ErrorCode' => 3, 'Message' => 'InvalidApiKey'], ': InvalidApiKey.', ['provider_error_code' => 3, 'provider_reason' => 'InvalidApiKey'], false],
    [400, ['ErrorCode' => 99, 'Message' => 'key abc'], '.', ['provider_error_code' => 99], false],
    [400, ['ErrorCode' => '4'], '.', [], false],
    [429, [], '.', [], true],
    [500, [], '.', [], false],
    [503, [], '.', [], true],
    [199, [], '.', [], false],
    [300, [], '.', [], false],
];
$codes = ['InternalError', 'UnknownError', 'InvalidApiKey', 'ThrottleUser', 'ThrottleHost', 'UserBlocked', 'InvalidUrl', 'InvalidParameter', 'TooManySites', 'UserNotFound', 'NotFound', 'AlreadyExists', 'NotAllowed', 'NotAuthorized', 'UnexpectedState', 'Deprecated'];
foreach ($codes as $index => $name) {
    $code = $index + 1;
    $cases[] = [400, ['ErrorCode' => $code, 'Message' => 'key abc'], ": {$name}.", ['provider_error_code' => $code, 'provider_reason' => $name], $code === 4 || $code === 5];
}
foreach ($cases as [$status, $body, $ending, $meta, $isRetryable]) {
    try {
        bingReport('queries', new BingReportsTestTransport($body, $status));
        bingReportsAssertSame("status {$status}", 'an exception', 'accepted');
    } catch (BingWebmasterTransportException $exception) {
        bingReportsAssertSame("message of {$status}", "Bing Webmaster request failed with HTTP status [{$status}]{$ending}", $exception->getMessage());
        bingReportsAssertSame("meta of {$status}", ['provider_http_status' => $status, ...$meta], $exception->getMeta());
        bingReportsAssertSame("retry of {$status}", $isRetryable, $exception->isRetryable());
        bingReportsAssertSame('status of the provider', $status, $exception->httpStatus);
        bingReportsAssertSame('an unsafe error', [false, 500, ErrorCodeEnum::MAATIFY_ERROR, ErrorCategoryEnum::SYSTEM], [$exception->isSafe(), $exception->getHttpStatus(), $exception->getErrorCode(), $exception->getCategory()]);
    }
}
$malformed = BingWebmasterMalformedResponseException::forPath('d', 'a list is required');
bingReportsAssertSame('a malformed response', [false, 500, ErrorCodeEnum::MAATIFY_ERROR, ErrorCategoryEnum::SYSTEM], [$malformed->isSafe(), $malformed->getHttpStatus(), $malformed->getErrorCode(), $malformed->getCategory()]);
foreach ([BingWebmasterInvalidRequestException::class, BingWebmasterMalformedResponseException::class, BingWebmasterTransportException::class] as $class) {
    bingReportsAssertSame("the family of {$class}", [BingWebmasterException::class, SeoExceptionInterface::class], array_values(array_intersect([BingWebmasterException::class, SeoExceptionInterface::class], [...(class_parents($class) ?: []), ...(class_implements($class) ?: [])])));
}

echo "Bing Webmaster report tests passed\n";
