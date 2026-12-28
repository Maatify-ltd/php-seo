<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Contract;

use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterAggregateCriteria;
use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterProductCriteria;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;

/** Sends the Merchant API requests. Your application implements it with its HTTP client and OAuth token. */
interface MerchantCenterTransportInterface
{
    /** Requests one product, and returns the HTTP status and the decoded JSON body of Google's response, also for an error status. */
    public function getProduct(
        MerchantCenterProductCriteria $request,
    ): MerchantCenterTransportResponseDTO;

    /** Requests one page of the aggregate statuses, and returns the HTTP status and the decoded JSON body, also for an error status. */
    public function listAggregateProductStatuses(
        MerchantCenterAggregateCriteria $request,
    ): MerchantCenterTransportResponseDTO;
}
