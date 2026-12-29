# Search Console

[Back to the usage guide](../USAGE_GUIDE.md)

- [Inspect a URL](#inspect-a-url): what Google knows about one page.
- [Performance reports](#performance-reports): clicks, impressions, and positions of your pages and search queries.

## Inspect a URL

The optional Search Console boundary inspects Google's indexed version of a URL
through the URL Inspection API. The library does not perform HTTP, OAuth, or
credential handling. A host application supplies a transport implementation and
keeps the resulting `SearchConsoleInspectionResultDTO` separate from core SEO
validation and scoring.

The following is an illustrative Host integration shape only; no output below
is attributed to this request. `HostSearchConsoleGateway` represents a
host-owned adapter around the host's configured HTTP and OAuth facilities:

```php
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleInspectionCriteria;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;
use Maatify\Seo\SearchConsole\Service\SearchConsoleInspectionService;
use Maatify\Seo\SearchConsole\Contract\SearchConsoleTransportInterface;

final readonly class HostSearchConsoleTransport implements SearchConsoleTransportInterface
{
    public function __construct(private HostSearchConsoleGateway $gateway)
    {
    }

    public function inspect(SearchConsoleInspectionCriteria $request): SearchConsoleTransportResponseDTO
    {
        $response = $this->gateway->inspect(
            $request->inspectionUrl,
            $request->siteUrl,
            $request->languageCode,
        );

        return new SearchConsoleTransportResponseDTO(
            httpStatus: $response->httpStatus,
            decodedBody: $response->decodedBody,
        );
    }
}

$service = new SearchConsoleInspectionService(
    new HostSearchConsoleTransport($hostSearchConsoleGateway),
    new SearchConsoleResponseMapper(),
);

$result = $service->inspect(new SearchConsoleInspectionCriteria(
    inspectionUrl: 'https://example.com/articles/seo/',
    siteUrl: 'https://example.com/',
    languageCode: 'en-US',
));
```

`HostSearchConsoleGateway` is intentionally not implemented by the library: it
owns the Google request, OAuth credentials, and the recommended
`webmasters.readonly` scope. The mapped result reports provider/index evidence
only; it does not alter `SeoMetaValidator`, scoring, summaries, batch reports, or
existing exporters. A missing provider `richResultsResult` remains `null` rather
than being treated as a pass, and this API is not a live Rich Results Test.

The mapper does not map `ampResult` or `mobileUsabilityResult`. Google deprecated
the second one. To use the AMP result, read it from the decoded body in the Host
transport.

[`search-console-response-mapping.php`](../../../examples/search-console-response-mapping.php)
uses a local sample transport to demonstrate request → response mapping. Its
example uses a **sample provider payload**, not a captured response or proof of
the state of a real URL. This is the exact PHP array used as the example's
sample provider payload:

```php
$sampleProviderPayload = [
    'inspectionResult' => [
        'inspectionResultLink' => 'https://search.google.com/search-console/inspect?resource_id=https%3A%2F%2Fexample.com%2F',
        'indexStatusResult' => [
            'verdict' => 'PASS',
            'coverageState' => 'Submitted and indexed',
            'robotsTxtState' => 'ALLOWED',
            'indexingState' => 'INDEXING_ALLOWED',
            'lastCrawlTime' => '2026-09-08T12:00:00Z',
            'pageFetchState' => 'SUCCESSFUL',
            'googleCanonical' => 'https://example.com/guides/seo',
            'userCanonical' => 'https://example.com/guides/seo',
            'crawledAs' => 'MOBILE',
            'sitemap' => ['https://example.com/sitemap.xml'],
            'referringUrls' => ['https://example.com/'],
        ],
        'richResultsResult' => [
            'verdict' => 'PASS',
            'detectedItems' => [[
                'richResultType' => 'Article',
                'items' => [[
                    'name' => 'SEO guide',
                    'issues' => [],
                ]],
            ]],
        ],
    ],
];
```

In the example, `SampleSearchConsoleTransport` returns that payload
with HTTP status `200`. The request and service call producing the mapped result
are:

```php
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleInspectionCriteria;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;
use Maatify\Seo\SearchConsole\Service\SearchConsoleInspectionService;

$service = new SearchConsoleInspectionService(
    new SampleSearchConsoleTransport($sampleProviderPayload),
    new SearchConsoleResponseMapper(),
);
$result = $service->inspect(new SearchConsoleInspectionCriteria(
    inspectionUrl: 'https://example.com/guides/seo',
    siteUrl: 'https://example.com/',
    languageCode: 'en-US',
));
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
```

The mapper returns this selected serialization for that exact request:

```json
{
  "provider_identity": "Google Search Console",
  "inspection_result_link": "https://search.google.com/search-console/inspect?resource_id=https%3A%2F%2Fexample.com%2F",
  "index_status_result": {
    "verdict": "PASS",
    "coverage_state": "Submitted and indexed",
    "robots_txt_state": "ALLOWED",
    "indexing_state": "INDEXING_ALLOWED",
    "last_crawl_time": "2026-09-08T12:00:00Z",
    "page_fetch_state": "SUCCESSFUL",
    "google_canonical": "https://example.com/guides/seo",
    "user_canonical": "https://example.com/guides/seo",
    "crawled_as": "MOBILE",
    "sitemap": ["https://example.com/sitemap.xml"],
    "referring_urls": ["https://example.com/"]
  },
  "rich_results_result": {
    "verdict": "PASS",
    "detected_items": [{
      "rich_result_type": "Article",
      "items": [{"name":"SEO guide","issues":[]}]
    }]
  }
}
```

`SearchConsoleInspectionCriteria` carries `inspectionUrl`, `siteUrl`, and optional `languageCode`.
The service percent-encodes non-ASCII characters in `inspectionUrl`, whose host
must be ASCII (Punycode). It sends `siteUrl` as given, because it must match the
property as Search Console defines it. Google does not document which form of a
non-ASCII `siteUrl` its API accepts, and the package has not tested it.
Google requires `inspectionUrl` to be under the property, so the service rejects
a URL outside it: a URL-prefix property covers one protocol, host, port, and
path prefix, and a domain property covers all its subdomains and protocols. A
URL-prefix `siteUrl` must end with `/`, as in `https://example.com/`. A
URL-prefix `siteUrl` with a non-ASCII host is not checked, because the package
cannot compare that host with the Punycode form of `inspectionUrl`. A non-ASCII
`sc-domain:` property is rejected; give its Punycode form. Google does not say
whether a host with a final dot, such as `example.com.`, belongs to the property
of `example.com`. The service follows the
[URL Standard](https://url.spec.whatwg.org/#concept-domain), where they are two
different hosts, and rejects it.
`languageCode` must have the shape of a BCP 47 tag, such as `en-US`; the service
does not check that Google supports the language.
The Host transport returns `httpStatus` plus a decoded body. The service
validates the request, invokes the transport once, and maps the body. An invalid
request throws `SearchConsoleInvalidRequestException`, a wrong response shape
`SearchConsoleMalformedResponseException`, and a non-2xx response
`SearchConsoleTransportException`, whose `isRetryable()` is `true` for 429 and
503. See the
[integration guide](../INTEGRATION_GUIDE.md) and
[`provider-failure-handling.php`](../../../examples/provider-failure-handling.php). The Host chooses retry/backoff policy,
maps package exceptions into its own application behavior, and never treats a
provider HTTP code as an application HTTP status automatically.

## Performance reports

`SearchConsoleAnalyticsService` reads the performance report through the
[Search Analytics API](https://developers.google.com/webmaster-tools/v1/searchanalytics/query). Your application implements
`SearchConsoleAnalyticsTransportInterface` with its HTTP client and an OAuth token with the `webmasters.readonly` scope:

```php
use Maatify\Seo\SearchConsole\Contract\SearchConsoleAnalyticsTransportInterface;
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleAnalyticsCriteria;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;

final class CurlSearchConsoleAnalyticsTransport implements SearchConsoleAnalyticsTransportInterface
{
    public function __construct(private string $accessToken)
    {
    }

    public function query(SearchConsoleAnalyticsCriteria $request): SearchConsoleTransportResponseDTO
    {
        $curl = curl_init('https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode($request->siteUrl) . '/searchAnalytics/query');
        curl_setopt_array($curl, [
            CURLOPT_POSTFIELDS => json_encode($request->toRequestBody(), JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $this->accessToken],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $json = curl_exec($curl);
        if (!is_string($json)) {
            throw new RuntimeException('Search Console could not be reached: ' . curl_error($curl));
        }
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $body = json_decode($json, true);
        if ($status === 200 && !is_array($body)) {
            throw new RuntimeException('Search Console sent a response that is not JSON.');
        }

        return new SearchConsoleTransportResponseDTO($status, is_array($body) ? $body : []);
    }
}
```

Ask for the ten best search queries of one week:

```php
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleAnalyticsCriteria;
use Maatify\Seo\SearchConsole\Service\SearchConsoleAnalyticsService;

$report = (new SearchConsoleAnalyticsService(new CurlSearchConsoleAnalyticsTransport($accessToken)))->query(
    new SearchConsoleAnalyticsCriteria(
        siteUrl: 'https://example.com/',
        startDate: '2026-12-01',
        endDate: '2026-12-07',
        dimensions: ['query'],
        rowLimit: 10,
    ),
);

foreach ($report->rows as $row) {
    echo $row->keys['query'], ': ', $row->clicks, ' clicks, position ', $row->position, "\n";
}
```

- **Groups:** each name in `dimensions` is a key in `$row->keys`. Without dimensions, one row holds the totals.
- **Bad responses:** let the transport throw when it cannot read a response, as above. An empty body would look like a report without rows.
- **Filters:** pass a list of `SearchConsoleAnalyticsFilterCriteria`, such as `new SearchConsoleAnalyticsFilterCriteria('page', '/blog/', 'contains')`. A row must match all of them. The `filterLists` of Google are not supported.
- **Other results:** `type` is `web` (the default), `image`, `video`, `news`, `discover`, `googleNews`, or `webMultimodal`. `scope: 'generativeAi'` asks for the generative AI results. `aggregationType` is `auto`, `byPage`, `byProperty`, or `byNewsShowcasePanel`. `siteUrl` can also be a domain property, such as `sc-domain:example.com`, or a creator profile that starts with `sc-creator-profile:`.
- **Long reports:** Google returns at most 25,000 rows in one response. Raise `startRow` by `rowLimit` until a response has no rows. Google does not promise to return every row.
- **Fresh data:** with `dataState: 'all'`, the newest numbers can still change. Google gives the first such day in `firstIncompleteDate` only when `date` is one of the dimensions, and the first such hour in `firstIncompleteHour` only with `dataState: 'hourly_all'` and the `hour` dimension. Without them, `null` does not mean that the numbers are final.
- **No position:** `position` is `null` where Google does not report it: in Discover, in Google News (`googleNews`), and with `scope: 'generativeAi'`.

The service checks the property, the dates, the limits, and that no name is empty. Google checks the rest, such as which
dimensions and types go together, and answers a wrong combination with status 400, which becomes a
`SearchConsoleTransportException`.
The mapping was checked against four live Google responses on 2026-12-28; the transport above was not.

[`search-console-analytics.php`](../../../examples/search-console-analytics.php) runs with a sample response.
