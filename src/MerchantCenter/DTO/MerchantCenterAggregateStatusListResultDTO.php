<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** One page of aggregate product statuses, with the token of the next page. */
final readonly class MerchantCenterAggregateStatusListResultDTO
{
    /**
     * @param list<MerchantCenterAggregateStatusResultDTO> $statuses
     */
    public function __construct(
        public array $statuses,
        public ?string $nextPageToken,
    ) {}
}
