<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Contract;

use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;

/** Sends the Merchant API requests. Your application implements it with its HTTP client and OAuth token. */
interface MerchantCenterTransportInterface
{
    /** Requests one product, and returns the HTTP status and the decoded JSON body of Google's response, also for an error status. */
    public function getProduct(
        MerchantCenterProductRequestDTO $request,
    ): MerchantCenterTransportResponseDTO;

    /** Requests one page of the aggregate statuses, and returns the HTTP status and the decoded JSON body, also for an error status. */
    public function listAggregateProductStatuses(
        MerchantCenterAggregateRequestDTO $request,
    ): MerchantCenterTransportResponseDTO;
}
