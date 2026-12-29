<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\DTO;

use Maatify\Seo\BingWebmaster\Enum\BingWebmasterCrawlIssueEnum;
use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** One page that Bing had a problem with. */
final readonly class BingWebmasterCrawlIssueDTO implements \JsonSerializable
{
    /**
     * @param int $httpStatus the status that the page returned to Bing
     * @param list<BingWebmasterCrawlIssueEnum> $issues every problem that the package knows
     * @param int $issueFlags the number that Bing sent, which also holds a problem that the package does not know
     * @throws SeoInvalidArgumentException when an issue has another type
     */
    public function __construct(
        public string $url,
        public int $httpStatus,
        public array $issues,
        public int $issueFlags,
        public int $inboundLinks,
    ) {
        ListItems::requireInstances($issues, BingWebmasterCrawlIssueEnum::class, 'issues');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'url' => $this->url,
            'http_status' => $this->httpStatus,
            'issues' => array_map(static fn(BingWebmasterCrawlIssueEnum $issue): string => $issue->name, $this->issues),
            'issue_flags' => $this->issueFlags,
            'inbound_links' => $this->inboundLinks,
        ];
    }
}
