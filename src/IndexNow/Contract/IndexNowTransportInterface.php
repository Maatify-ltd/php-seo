<?php

declare(strict_types=1);

namespace Maatify\Seo\IndexNow\Contract;

use Maatify\Seo\IndexNow\DTO\IndexNowRequestDTO;

/** Sends the IndexNow request. Your application implements it with its HTTP client. */
interface IndexNowTransportInterface
{
    /**
     * Posts `$request->toRequestBody()` as JSON to `$request->endpoint`, with the header `Content-Type: application/json; charset=utf-8`.
     *
     * @return int the HTTP status of the response, also for an error
     */
    public function submit(IndexNowRequestDTO $request): int;
}
