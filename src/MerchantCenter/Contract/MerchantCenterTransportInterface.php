<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Contract;

use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterAggregateCriteria;
use Maatify\Seo\MerchantCenter\Criteria\MerchantCenterProductCriteria;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;

/** Sends the Merchant API requests. Your application implements it with its HTTP client and OAuth token. */
interface MerchantCenterTransportInterface
{
    /**
     * Gets `products/v1/{name}` of the Merchant API, with the name as it is. Returns the HTTP status and the decoded JSON body,
     * also for an error status.
     */
    public function getProduct(
        MerchantCenterProductCriteria $request,
    ): MerchantCenterTransportResponseDTO;

    /**
     * Gets `issueresolution/v1/{parent}/aggregateProductStatuses` of the Merchant API, with the page size, page token, and
     * filter of the request that are not null. Returns the HTTP status and the decoded JSON body, also for an error status.
     */
    public function listAggregateProductStatuses(
        MerchantCenterAggregateCriteria $request,
    ): MerchantCenterTransportResponseDTO;
}
