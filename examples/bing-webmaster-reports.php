<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\BingWebmaster\Contract\BingWebmasterTransportInterface;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterRequestDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterTransportResponseDTO;
use Maatify\Seo\BingWebmaster\Service\BingWebmasterReportService;

// Sample responses, not data of a real site. Your transport sends the request to Bing instead.
final class SampleBingWebmasterTransport implements BingWebmasterTransportInterface
{
    public function get(BingWebmasterRequestDTO $request): BingWebmasterTransportResponseDTO
    {
        echo 'Request: ' . $request->url() . "\n";

        return new BingWebmasterTransportResponseDTO(200, ['d' => match ($request->method) {
            'GetQueryStats' => [
                ['Query' => 'running shoes', 'Date' => '/Date(1796371200000-0800)/', 'Clicks' => 120, 'Impressions' => 2400, 'AvgClickPosition' => 3, 'AvgImpressionPosition' => 4],
                ['Query' => 'light shoes', 'Date' => '/Date(1796371200000-0800)/', 'Clicks' => 8, 'Impressions' => 640, 'AvgClickPosition' => 9, 'AvgImpressionPosition' => 11],
            ],
            'GetCrawlIssues' => [
                ['Url' => 'https://example.com/old-shoes', 'HttpCode' => 404, 'Issues' => 4, 'InLinks' => 12],
            ],
            default => [],
        }]);
    }
}

$service = new BingWebmasterReportService(new SampleBingWebmasterTransport());

foreach ($service->queries('https://example.com/') as $row) {
    printf("%s, %s: %d clicks, %d impressions\n", $row->date, $row->name, $row->clicks, $row->impressions);
}
foreach ($service->crawlIssues('https://example.com/') as $page) {
    printf("%s: %s, %d links\n", $page->url, implode(', ', array_column($page->issues, 'name')), $page->inboundLinks);
}
