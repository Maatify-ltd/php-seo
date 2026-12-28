<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Criteria;

/** The resource name of the product to read. */
final readonly class MerchantCenterProductCriteria
{
    public function __construct(
        public string $name,
    ) {}
}
