<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** The product counts and issues for one reporting context and country. */
final readonly class MerchantCenterAggregateStatusResultDTO
{
    /**
     * @param list<MerchantCenterAggregateIssueDTO> $itemLevelIssues
     */
    public function __construct(
        public string $name,
        public string $reportingContext,
        public string $country,
        public ?MerchantCenterAggregateStatisticsDTO $stats,
        public array $itemLevelIssues,
    ) {}
}
