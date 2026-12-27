<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Contract;

use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionRequestDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleTransportResponseDTO;

/** Sends the URL Inspection API request. Your application implements it with its HTTP client and OAuth token. */
interface SearchConsoleTransportInterface
{
    public function inspect(SearchConsoleInspectionRequestDTO $request): SearchConsoleTransportResponseDTO;
}
