<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\MerchantCenter\Contract\MerchantCenterTransportInterface;
use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterAggregateCriteria;
use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterProductCriteria;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;
use Maatify\Seo\MerchantCenter\Mapper\MerchantCenterResponseMapper;
use Maatify\Seo\MerchantCenter\Service\MerchantCenterDiagnosticsService;

/*
 * Runs sanitized Google responses through the production service and mapper.
 * The provenance and the limits of the fixture are in the JSON file. The test needs no network.
 */

function assertSameMerchantFixture(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$json = (string) file_get_contents(__DIR__ . '/Fixtures/MerchantCenter/merchant-api.json');

/**
 * @var array{
 *     provenance: array{source_kind: string, contains_real_secrets: bool},
 *     cases: array{
 *         disapproved_product: array{httpStatus: int, request: array{name: string}, body: array{
 *             name: string,
 *             base64EncodedName: string,
 *             productStatus: array{
 *                 destinationStatuses: list<array{reportingContext: string, disapprovedCountries: list<string>}>,
 *                 itemLevelIssues: list<array<string, string|list<string>>>,
 *                 creationDate: string,
 *                 lastUpdateDate: string,
 *                 googleExpirationDate: string
 *             }
 *         }},
 *         empty_aggregate_list: array{httpStatus: int, request: array{parent: string}, body: array<string, mixed>}
 *     }
 * } $fixture
 */
$fixture = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

assertSameMerchantFixture('source kind', 'REAL_PROVIDER_CAPTURE', $fixture['provenance']['source_kind']);
assertSameMerchantFixture('no real secrets', false, $fixture['provenance']['contains_real_secrets']);
// Every domain-like text and account number in the decoded cases.
$domains = [];
$accounts = [];
array_walk_recursive($fixture['cases'], static function (mixed $value) use (&$domains, &$accounts): void {
    if (!is_string($value)) {
        return;
    }
    preg_match_all('~(?:[a-z0-9_-]+\.)+[a-z][a-z0-9-]+~i', rawurldecode($value), $found);
    array_push($domains, ...$found[0]);
    preg_match_all('~accounts/([^/]+)~', $value, $found);
    array_push($accounts, ...$found[1]);
});
sort($domains);
assertSameMerchantFixture('placeholder domains only', ['support.google.com', 'www.example.com'], array_values(array_unique($domains)));
assertSameMerchantFixture('placeholder account only', ['123'], array_values(array_unique($accounts)));

$transport = new class ($fixture['cases']) implements MerchantCenterTransportInterface {
    /**
     * @param array{
     *     disapproved_product: array{httpStatus: int, body: array<string, mixed>},
     *     empty_aggregate_list: array{httpStatus: int, body: array<string, mixed>}
     * } $cases
     */
    public function __construct(private readonly array $cases) {}

    public function getProduct(MerchantCenterProductCriteria $request): MerchantCenterTransportResponseDTO
    {
        return new MerchantCenterTransportResponseDTO($this->cases['disapproved_product']['httpStatus'], $this->cases['disapproved_product']['body']);
    }

    public function listAggregateProductStatuses(MerchantCenterAggregateCriteria $request): MerchantCenterTransportResponseDTO
    {
        return new MerchantCenterTransportResponseDTO($this->cases['empty_aggregate_list']['httpStatus'], $this->cases['empty_aggregate_list']['body']);
    }
};
$service = new MerchantCenterDiagnosticsService($transport, new MerchantCenterResponseMapper());

$product = $fixture['cases']['disapproved_product'];
$status = $product['body']['productStatus'];
$result = $service->getProductDiagnostics(new MerchantCenterProductCriteria($product['request']['name']));
// The second issue has no attribute, and the destination has no approved or pending countries.
assertSameMerchantFixture('disapproved_product: mapped result', [
    'product_name' => $product['body']['name'],
    'destination_statuses' => array_map(static fn(array $destination): array => [
        'reporting_context' => $destination['reportingContext'],
        'approved_countries' => [],
        'pending_countries' => [],
        'disapproved_countries' => $destination['disapprovedCountries'],
    ], $status['destinationStatuses']),
    'item_level_issues' => array_map(static fn(array $issue): array => [
        'code' => $issue['code'],
        'severity' => $issue['severity'],
        'resolution' => $issue['resolution'],
        'attribute' => $issue['attribute'] ?? null,
        'reporting_context' => $issue['reportingContext'],
        'description' => $issue['description'],
        'detail' => $issue['detail'],
        'documentation' => $issue['documentation'],
        'applicable_countries' => $issue['applicableCountries'],
    ], $status['itemLevelIssues']),
    'creation_date' => $status['creationDate'],
    'last_update_date' => $status['lastUpdateDate'],
    'google_expiration_date' => $status['googleExpirationDate'],
    'base64_encoded_name' => $product['body']['base64EncodedName'],
], json_decode(json_encode($result, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR));
assertSameMerchantFixture('product issue resolution is lowercase', 'merchant_action', $result->itemLevelIssues[0]->resolution);

$aggregate = $service->listAggregateProductDiagnostics(new MerchantCenterAggregateCriteria($fixture['cases']['empty_aggregate_list']['request']['parent']));
assertSameMerchantFixture('empty_aggregate_list: no statuses', [], $aggregate->statuses);
assertSameMerchantFixture('empty_aggregate_list: no page token', null, $aggregate->nextPageToken);

echo "Merchant Center provider fixture tests passed\n";
