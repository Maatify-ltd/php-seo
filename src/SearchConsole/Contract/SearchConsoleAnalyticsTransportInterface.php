<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Contract;

use Maatify\Seo\SearchConsole\Criteria\SearchConsoleAnalyticsCriteria;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;

/** Sends the Search Analytics request. Your application implements it with its HTTP client and OAuth token. */
interface SearchConsoleAnalyticsTransportInterface
{
    /**
     * Posts `toRequestBody()` as JSON to `sites/{siteUrl}/searchAnalytics/query`, with `siteUrl` percent-encoded. Returns the
     * HTTP status and the decoded JSON body, also for an error status.
     */
    public function query(SearchConsoleAnalyticsCriteria $request): SearchConsoleTransportResponseDTO;
}
