<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Criteria;

/** The account, page, and filter of an aggregate product status request. */
final readonly class MerchantCenterAggregateCriteria
{
    public function __construct(
        public string $parent,
        public ?int $pageSize = null,
        public ?string $pageToken = null,
        public ?string $filter = null,
    ) {}
}
