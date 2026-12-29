<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The product counts and issues for one reporting context and country. */
final readonly class MerchantCenterAggregateStatusResultDTO implements \JsonSerializable
{
    /**
     * A value is null when Google does not send it.
     *
     * @param list<MerchantCenterAggregateIssueDTO> $itemLevelIssues
     * @throws SeoInvalidArgumentException when an issue has another type
     */
    public function __construct(
        public string $name,
        public string $reportingContext,
        public string $country,
        public ?MerchantCenterAggregateStatisticsDTO $stats,
        public array $itemLevelIssues,
    ) {
        ListItems::requireInstances($itemLevelIssues, MerchantCenterAggregateIssueDTO::class, 'itemLevelIssues');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'reporting_context' => $this->reportingContext,
            'country' => $this->country,
            'stats' => $this->stats,
            'item_level_issues' => $this->itemLevelIssues,
        ];
    }
}
