<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\DTO;

/** The clicks and impressions of the whole site on one date. */
final readonly class BingWebmasterTrafficStatsDTO implements \JsonSerializable
{
    /**
     * @param string $date as `YYYY-MM-DD`
     */
    public function __construct(
        public string $date,
        public int $clicks,
        public int $impressions,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'date' => $this->date,
            'clicks' => $this->clicks,
            'impressions' => $this->impressions,
        ];
    }
}
