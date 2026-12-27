<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** The product counts of one aggregate status. Google sends them as strings, and they stay strings. */
final readonly class MerchantCenterAggregateStatisticsDTO
{
    public function __construct(
        public string $activeCount,
        public string $pendingCount,
        public string $disapprovedCount,
        public string $expiringCount,
    ) {}
}
