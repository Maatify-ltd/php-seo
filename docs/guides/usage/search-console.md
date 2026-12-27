# Search Console Inspection

[Back to the usage guide](../USAGE_GUIDE.md)

The optional Search Console boundary inspects Google's indexed version of a URL
through the URL Inspection API. The library does not perform HTTP, OAuth, or
credential handling. A host application supplies a transport implementation and
keeps the resulting `SearchConsoleInspectionResultDTO` separate from core SEO
validation and scoring.

The following is an illustrative Host integration shape only; no output below
is attributed to this request. `HostSearchConsoleGateway` represents a
host-owned adapter around the host's configured HTTP and OAuth facilities:

```php
use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;
use Maatify\Seo\SearchConsole\Service\SearchConsoleInspectionService;
use Maatify\Seo\SearchConsole\Contract\SearchConsoleTransportInterface;

final readonly class HostSearchConsoleTransport implements SearchConsoleTransportInterface
{
    public function __construct(private HostSearchConsoleGateway $gateway)
    {
    }

    public function inspect(SearchConsoleInspectionRequestDTO $request): SearchConsoleTransportResponseDTO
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

$result = $service->inspect(new SearchConsoleInspectionRequestDTO(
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
fixture is a **sample provider payload**, not a captured response or proof of
the state of a real URL. This is the exact PHP array used as the fixture's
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

In the executed fixture, `SampleSearchConsoleTransport` returns that payload
with HTTP status `200`. The request and service call producing the mapped result
are:

```php
use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;
use Maatify\Seo\SearchConsole\Service\SearchConsoleInspectionService;

$service = new SearchConsoleInspectionService(
    new SampleSearchConsoleTransport($sampleProviderPayload),
    new SearchConsoleResponseMapper(),
);
$result = $service->inspect(new SearchConsoleInspectionRequestDTO(
    inspectionUrl: 'https://example.com/guides/seo',
    siteUrl: 'https://example.com/',
    languageCode: 'en-US',
));
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
```

The mapper returns this selected serialization for that exact fixture request:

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

The request DTO carries `inspectionUrl`, `siteUrl`, and optional `languageCode`.
The service percent-encodes non-ASCII characters in `inspectionUrl`, whose host
must be ASCII (Punycode). It sends `siteUrl` as given, because it must match the
property as Search Console defines it. Google does not document which form of a
non-ASCII `siteUrl` its API accepts, and the package has not tested it.
Google requires `inspectionUrl` to be under the property, so the service rejects
a URL outside it: a URL-prefix property covers one protocol, host, port, and
path prefix, and a domain property covers all its subdomains and protocols. A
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
validates the request, invokes the transport once, and maps the body. Invalid
requests, malformed required response shape, and non-2xx transport responses
have distinct package exception types. The Host chooses retry/backoff policy,
maps package exceptions into its own application behavior, and never treats a
provider HTTP code as an application HTTP status automatically.
