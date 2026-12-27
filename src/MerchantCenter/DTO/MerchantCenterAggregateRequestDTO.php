<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** The account, page, and filter of an aggregate product status request. */
final readonly class MerchantCenterAggregateRequestDTO
{
    public function __construct(
        public string $parent,
        public ?int $pageSize = null,
        public ?string $pageToken = null,
        public ?string $filter = null,
    ) {}
}
