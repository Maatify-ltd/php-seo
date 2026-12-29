<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Criteria;

/** The resource name of the product to read. */
final readonly class MerchantCenterProductCriteria
{
    /** @param string $name as `accounts/{account}/products/{product}`. A product ID with one of `/ ? # % \` must be base64url encoded. */
    public function __construct(
        public string $name,
    ) {}
}
