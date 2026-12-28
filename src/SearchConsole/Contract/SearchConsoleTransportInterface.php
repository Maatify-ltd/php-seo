<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Contract;

use Maatify\Seo\SearchConsole\Criteria\SearchConsoleInspectionCriteria;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;

/** Sends the URL Inspection API request. Your application implements it with its HTTP client and OAuth token. */
interface SearchConsoleTransportInterface
{
    /** Sends the request and returns the HTTP status and the decoded JSON body of Google's response, also for an error status. */
    public function inspect(SearchConsoleInspectionCriteria $request): SearchConsoleTransportResponseDTO;
}
