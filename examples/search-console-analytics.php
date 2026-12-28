<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\SearchConsole\Contract\SearchConsoleAnalyticsTransportInterface;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleAnalyticsRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;
use Maatify\Seo\SearchConsole\Service\SearchConsoleAnalyticsService;

// A sample response, not data of a real site. Your transport sends the request to Google instead.
final class SampleAnalyticsTransport implements SearchConsoleAnalyticsTransportInterface
{
    public function query(SearchConsoleAnalyticsRequestDTO $request): SearchConsoleTransportResponseDTO
    {
        echo 'Request body: ' . json_encode($request->toRequestBody(), JSON_THROW_ON_ERROR) . "\n\n";

        return new SearchConsoleTransportResponseDTO(200, [
            'rows' => [
                ['keys' => ['running shoes'], 'clicks' => 120, 'impressions' => 2400, 'ctr' => 0.05, 'position' => 3.4],
                ['keys' => ['light shoes'], 'clicks' => 8, 'impressions' => 640, 'ctr' => 0.0125, 'position' => 11.2],
            ],
            'responseAggregationType' => 'byProperty',
        ]);
    }
}

$report = (new SearchConsoleAnalyticsService(new SampleAnalyticsTransport()))->query(new SearchConsoleAnalyticsRequestDTO(
    siteUrl: 'https://example.com/',
    startDate: '2026-12-01',
    endDate: '2026-12-07',
    dimensions: ['query'],
    rowLimit: 10,
));

foreach ($report->rows as $row) {
    printf("%s: %d clicks, %d impressions, position %.1f\n", $row->keys['query'], $row->clicks, $row->impressions, $row->position);
}
