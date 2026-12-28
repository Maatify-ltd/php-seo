<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\Contract;

use Maatify\Seo\BingWebmaster\DTO\BingWebmasterRequestDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterTransportResponseDTO;

/** Sends a request to the Bing Webmaster API. Your application implements it with its HTTP client and its API key or OAuth token. */
interface BingWebmasterTransportInterface
{
    /** Gets `url()` with your API key or OAuth token, and returns the HTTP status and the decoded JSON body, also for an error status. */
    public function get(BingWebmasterRequestDTO $request): BingWebmasterTransportResponseDTO;
}
