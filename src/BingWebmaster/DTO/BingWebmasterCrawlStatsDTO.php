<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\DTO;

/** What the crawler of Bing found on the site on one date. */
final readonly class BingWebmasterCrawlStatsDTO implements \JsonSerializable
{
    /**
     * @param string $date as `YYYY-MM-DD`
     * @param ?int $connectionTimeouts null when Bing does not send it
     * @param ?int $dnsFailures null when Bing does not send it
     */
    public function __construct(
        public string $date,
        public int $crawledPages,
        public int $pagesInIndex,
        public int $inboundLinks,
        public int $crawlErrors,
        public int $status2xxPages,
        public int $status301Pages,
        public int $status302Pages,
        public int $status4xxPages,
        public int $status5xxPages,
        public int $otherStatusPages,
        public int $blockedByRobotsTxt,
        public int $malwarePages,
        public ?int $connectionTimeouts = null,
        public ?int $dnsFailures = null,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'date' => $this->date,
            'crawled_pages' => $this->crawledPages,
            'pages_in_index' => $this->pagesInIndex,
            'inbound_links' => $this->inboundLinks,
            'crawl_errors' => $this->crawlErrors,
            'status_2xx_pages' => $this->status2xxPages,
            'status_301_pages' => $this->status301Pages,
            'status_302_pages' => $this->status302Pages,
            'status_4xx_pages' => $this->status4xxPages,
            'status_5xx_pages' => $this->status5xxPages,
            'other_status_pages' => $this->otherStatusPages,
            'blocked_by_robots_txt' => $this->blockedByRobotsTxt,
            'malware_pages' => $this->malwarePages,
            'connection_timeouts' => $this->connectionTimeouts,
            'dns_failures' => $this->dnsFailures,
        ];
    }
}
