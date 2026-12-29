# Merchant Center Diagnostics

[Back to the usage guide](../USAGE_GUIDE.md)

The optional Merchant Center boundary provides typed DTOs and orchestration for reading product eligibility and issues from the Google Merchant API v1. The library handles the validation and mapping, but the host application is responsible for the HTTP transport, OAuth (`https://www.googleapis.com/auth/content`), JSON decoding, pagination, and scheduling.

The host must implement `MerchantCenterTransportInterface`. Unknown provider values are passed through safely, and the library does not attempt automatic remediation. The code below is an illustrative Host transport integration shape; its requests are not the source of the sample output that follows.

```php
use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterAggregateCriteria;
use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterProductCriteria;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;
use Maatify\Seo\MerchantCenter\Mapper\MerchantCenterResponseMapper;
use Maatify\Seo\MerchantCenter\Service\MerchantCenterDiagnosticsService;
use Maatify\Seo\MerchantCenter\Contract\MerchantCenterTransportInterface;

final readonly class HostMerchantCenterTransport implements MerchantCenterTransportInterface
{
    public function __construct(private HostMerchantCenterGateway $gateway)
    {
    }

    public function getProduct(
        MerchantCenterProductCriteria $request
    ): MerchantCenterTransportResponseDTO {
        // Host executes GET https://merchantapi.googleapis.com/products/v1/{$request->name}
        $response = $this->gateway->fetchProduct($request->name);

        return new MerchantCenterTransportResponseDTO(
            httpStatus: $response->httpStatus,
            decodedBody: $response->decodedBody,
        );
    }

    public function listAggregateProductStatuses(
        MerchantCenterAggregateCriteria $request
    ): MerchantCenterTransportResponseDTO {
        // Host executes GET https://merchantapi.googleapis.com/issueresolution/v1/{$request->parent}/aggregateProductStatuses
        $response = $this->gateway->fetchAggregateStatuses(
            $request->parent,
            $request->pageSize,
            $request->pageToken,
            $request->filter
        );

        return new MerchantCenterTransportResponseDTO(
            httpStatus: $response->httpStatus,
            decodedBody: $response->decodedBody,
        );
    }
}

$service = new MerchantCenterDiagnosticsService(
    new HostMerchantCenterTransport($hostMerchantCenterGateway),
    new MerchantCenterResponseMapper(),
);

// Fetch specific product diagnostics
$productResult = $service->getProductDiagnostics(
    new MerchantCenterProductCriteria(
        name: 'accounts/123/products/en~US~sku123'
    )
);

// Fetch aggregate statistics (host manages pagination via nextPageToken)
$aggregateResult = $service->listAggregateProductDiagnostics(
    new MerchantCenterAggregateCriteria(
        parent: 'accounts/123',
        pageSize: 100, // Google lowers a value above 250 to 250
    )
);
```

The service accepts only `accounts/{account}` as `parent` and
`accounts/{account}/products/{product}` as `name`, the formats that Google
publishes, and a `pageSize` from 1 to 2147483647, the largest `int32`. Another
value throws `MerchantCenterInvalidRequestException` before the transport is
called.

A response that is not 2xx throws `MerchantCenterTransportException`, whose
`isRetryable()` is `true` for 429 and 503. A response with a wrong shape throws
`MerchantCenterMalformedResponseException`. See the
[integration guide](../INTEGRATION_GUIDE.md) and
[`provider-failure-handling.php`](../../../examples/provider-failure-handling.php).

`filter` accepts only `reportingContext` and `country`, such as
`reportingContext = "SHOPPING_ADS" AND country = "US"`. Without `pageSize`,
Google returns 25 rows.

The transport puts the product name in the URL as it is. If a part of the
product ID, such as the offer ID, contains `/`, `%`, or `~`, Google requires the
last segment in unpadded base64url. The service also refuses a name or parent
with a control character, `%`, `?`, `#`, or `\`, or with `.` or `..` as a
segment, because the URL would name something else. It accepts a space, which your
HTTP client must encode, and it cannot detect an extra `~`. Google recommends this form for every
product:

```php
$productId = 'en~US~sku/123';
$name = 'accounts/123/products/' . rtrim(strtr(base64_encode($productId), '+/', '-_'), '=');
// accounts/123/products/ZW5-VVN-c2t1LzEyMw
```

The product result also has this name in `base64EncodedName` when Google returns it.

[`merchant-center-diagnostics.php`](../../../examples/merchant-center-diagnostics.php)
uses local sample data and a sample `MerchantCenterTransportInterface`. The
**sample provider payload** demonstrates fields the mapper accepts; it is not
live account data. This PHP array is its sample payload:

```php
$sampleProviderPayload = [
    'name' => 'accounts/123/products/en~US~sku123',
    'productStatus' => [
        'destinationStatuses' => [[
            'reportingContext' => 'SHOPPING_ADS',
            'approvedCountries' => ['US'],
            'pendingCountries' => [],
            'disapprovedCountries' => [],
        ]],
        'itemLevelIssues' => [[
            'code' => 'missing_value',
            'severity' => 'DISAPPROVED',
            'resolution' => 'merchant_action',
            'attribute' => 'title',
            'reportingContext' => 'SHOPPING_ADS',
            'description' => 'A title is missing.',
            'detail' => 'Add a title to the product.',
            'documentation' => 'https://support.google.com/merchants/answer/example',
            'applicableCountries' => ['US', 'CA'],
        ]],
        'creationDate' => '2026-09-01T10:00:00Z',
        'lastUpdateDate' => '2026-09-08T12:00:00Z',
        'googleExpirationDate' => '2026-10-08T12:00:00Z',
    ],
];
```

In the example, `SampleMerchantCenterTransport` returns that payload
with HTTP status `200`. This exact product request is passed to the diagnostic
service:

```php
use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterProductCriteria;
use Maatify\Seo\MerchantCenter\Mapper\MerchantCenterResponseMapper;
use Maatify\Seo\MerchantCenter\Service\MerchantCenterDiagnosticsService;

$service = new MerchantCenterDiagnosticsService(
    new SampleMerchantCenterTransport($sampleProviderPayload),
    new MerchantCenterResponseMapper(),
);
$result = $service->getProductDiagnostics(new MerchantCenterProductCriteria(
    name: 'accounts/123/products/en~US~sku123',
));
echo json_encode([
    'productName' => $result->productName,
    'destinationStatuses' => array_map(
        static fn ($status): array => [
            'reportingContext' => $status->reportingContext,
            'approvedCountries' => $status->approvedCountries,
            'pendingCountries' => $status->pendingCountries,
            'disapprovedCountries' => $status->disapprovedCountries,
        ],
        $result->destinationStatuses,
    ),
    'itemLevelIssues' => array_map(
        static fn ($issue): array => [
            'code' => $issue->code,
            'severity' => $issue->severity,
            'resolution' => $issue->resolution,
            'attribute' => $issue->attribute,
            'description' => $issue->description,
            'detail' => $issue->detail,
            'applicableCountries' => $issue->applicableCountries,
        ],
        $result->itemLevelIssues,
    ),
    'creationDate' => $result->creationDate,
    'lastUpdateDate' => $result->lastUpdateDate,
    'googleExpirationDate' => $result->googleExpirationDate,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
```

The following is a selected projection of the mapped DTO returned for that
request:

```json
{
  "productName": "accounts/123/products/en~US~sku123",
  "destinationStatuses": [{
    "reportingContext": "SHOPPING_ADS",
    "approvedCountries": ["US"],
    "pendingCountries": [],
    "disapprovedCountries": []
  }],
  "itemLevelIssues": [{
    "code": "missing_value",
    "severity": "DISAPPROVED",
    "resolution": "merchant_action",
    "attribute": "title",
    "description": "A title is missing.",
    "detail": "Add a title to the product.",
    "applicableCountries": ["US", "CA"]
  }],
  "creationDate": "2026-09-01T10:00:00Z",
  "lastUpdateDate": "2026-09-08T12:00:00Z",
  "googleExpirationDate": "2026-10-08T12:00:00Z"
}
```

The request carries a product resource `name`. The Host implementation supplies
network access, OAuth credentials, and decoded transport values; the service
validates the request, invokes the transport, and maps provider fields into a
`MerchantCenterProductStatusResultDTO` or aggregate status DTO. Aggregate
results include `nextPageToken` for Host-managed
pagination. Malformed responses and non-2xx responses are package exceptions;
the Host owns retry/backoff and application error mapping. The output is
provider evidence and issue mapping: this DTO does not add a separate overall
eligibility verdict, promise real-world item approval, or remediate issues.
