<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** One page of aggregate product statuses, with the token of the next page. */
final readonly class MerchantCenterAggregateStatusListResultDTO implements \JsonSerializable
{
    /**
     * @param list<MerchantCenterAggregateStatusResultDTO> $statuses
     * @param ?string $nextPageToken null on the last page
     */
    public function __construct(
        public array $statuses,
        public ?string $nextPageToken,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'statuses' => $this->statuses,
            'next_page_token' => $this->nextPageToken,
        ];
    }
}
