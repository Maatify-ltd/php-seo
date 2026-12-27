<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Contract;

use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;

/** Sends the Merchant API requests. Your application implements it with its HTTP client and OAuth token. */
interface MerchantCenterTransportInterface
{
    public function getProduct(
        MerchantCenterProductRequestDTO $request,
    ): MerchantCenterTransportResponseDTO;

    public function listAggregateProductStatuses(
        MerchantCenterAggregateRequestDTO $request,
    ): MerchantCenterTransportResponseDTO;
}
