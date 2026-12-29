<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** One page of aggregate product statuses, with the token of the next page. */
final readonly class MerchantCenterAggregateStatusListResultDTO implements \JsonSerializable
{
    /**
     * @param list<MerchantCenterAggregateStatusResultDTO> $statuses
     * @param ?string $nextPageToken null on the last page
     * @throws SeoInvalidArgumentException when a status has another type
     */
    public function __construct(
        public array $statuses,
        public ?string $nextPageToken,
    ) {
        ListItems::requireInstances($statuses, MerchantCenterAggregateStatusResultDTO::class, 'statuses');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'statuses' => $this->statuses,
            'next_page_token' => $this->nextPageToken,
        ];
    }
}
