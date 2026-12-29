<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\Enum;

/** The problems of a page in the crawl report. Bing adds up the numbers of all problems of one page. */
enum BingWebmasterCrawlIssueEnum: int
{
    case Code301 = 1;
    case Code302 = 2;
    case Code4xx = 4;
    case Code5xx = 8;
    case BlockedByRobotsTxt = 16;
    case ContainsMalware = 32;
    case ImportantUrlBlockedByRobotsTxt = 64;
    case DnsErrors = 128;
    case TimeOutErrors = 256;

    /**
     * Splits the number of Bing into its problems. A flag that the package does not know is left out.
     *
     * @return list<self>
     */
    public static function fromFlags(int $flags): array
    {
        return array_values(array_filter(self::cases(), static fn(self $issue): bool => ($flags & $issue->value) !== 0));
    }
}
