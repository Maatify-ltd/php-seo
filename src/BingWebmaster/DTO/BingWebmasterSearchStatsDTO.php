<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\DTO;

/** The performance of one search query or one page on one date. */
final readonly class BingWebmasterSearchStatsDTO implements \JsonSerializable
{
    /**
     * @param string $name the search query, or the URL of the page
     * @param string $date as `YYYY-MM-DD`
     * @param ?float $averageClickPosition the average position when a user clicked, or null when Bing sends -1, which means no value
     * @param float $averageImpressionPosition the average position when the page was shown, as Bing sends it
     */
    public function __construct(
        public string $name,
        public string $date,
        public int $clicks,
        public int $impressions,
        public ?float $averageClickPosition,
        public float $averageImpressionPosition,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'date' => $this->date,
            'clicks' => $this->clicks,
            'impressions' => $this->impressions,
            'average_click_position' => $this->averageClickPosition,
            'average_impression_position' => $this->averageImpressionPosition,
        ];
    }
}
