<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\DTO;

/** The performance of one group, such as one search query. */
final readonly class SearchConsoleAnalyticsRowDTO implements \JsonSerializable
{
    /**
     * @param array<string, string> $keys the value of each requested dimension, such as `['query' => 'red shoes']`
     * @param float $ctr clicks divided by impressions, from 0 to 1
     * @param ?float $position the average position in the results, or null where Google does not report it, such as in Discover
     */
    public function __construct(
        public array $keys,
        public float $clicks,
        public float $impressions,
        public float $ctr,
        public ?float $position,
    ) {}

    /** @return array{keys: array<string, string>, clicks: float, impressions: float, ctr: float, position: ?float} */
    public function jsonSerialize(): array
    {
        return [
            'keys' => $this->keys,
            'clicks' => $this->clicks,
            'impressions' => $this->impressions,
            'ctr' => $this->ctr,
            'position' => $this->position,
        ];
    }
}
