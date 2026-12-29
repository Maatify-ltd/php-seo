<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/**
 * The product counts of one aggregate status. Google sends them as strings, and they stay strings. A count that Google leaves
 * out is '0'.
 */
final readonly class MerchantCenterAggregateStatisticsDTO implements \JsonSerializable
{
    public function __construct(
        public string $activeCount,
        public string $pendingCount,
        public string $disapprovedCount,
        public string $expiringCount,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'active_count' => $this->activeCount,
            'pending_count' => $this->pendingCount,
            'disapproved_count' => $this->disapprovedCount,
            'expiring_count' => $this->expiringCount,
        ];
    }
}
