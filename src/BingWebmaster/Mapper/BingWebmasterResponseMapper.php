<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\Mapper;

use Maatify\Seo\BingWebmaster\DTO\BingWebmasterCrawlIssueDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterCrawlStatsDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterSearchStatsDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterTrafficStatsDTO;
use Maatify\Seo\BingWebmaster\Enum\BingWebmasterCrawlIssueEnum;
use Maatify\Seo\BingWebmaster\Exception\BingWebmasterMalformedResponseException;

/** Turns a decoded response of the Bing Webmaster API into DTOs. */
final class BingWebmasterResponseMapper
{
    /**
     * Reads the response of GetQueryStats or GetPageStats. Bing writes the URL of the page in the field `Query` too.
     *
     * @param array<string, mixed> $decodedBody
     * @return list<BingWebmasterSearchStatsDTO>
     * @throws BingWebmasterMalformedResponseException When a required value is missing or has another type.
     */
    public function mapSearchStats(array $decodedBody): array
    {
        return $this->mapRows($decodedBody, fn(array $row, string $path): BingWebmasterSearchStatsDTO => new BingWebmasterSearchStatsDTO(
            name: $this->string($row, 'Query', $path),
            date: $this->date($row, $path),
            clicks: $this->integer($row, 'Clicks', $path),
            impressions: $this->integer($row, 'Impressions', $path),
            // The live service sends -1 when it has no value, also for rows with clicks.
            averageClickPosition: ($position = $this->number($row, 'AvgClickPosition', $path)) === -1.0 ? null : $position,
            averageImpressionPosition: $this->number($row, 'AvgImpressionPosition', $path),
        ));
    }

    /**
     * @param array<string, mixed> $decodedBody
     * @return list<BingWebmasterTrafficStatsDTO>
     * @throws BingWebmasterMalformedResponseException When a required value is missing or has another type.
     */
    public function mapTrafficStats(array $decodedBody): array
    {
        return $this->mapRows($decodedBody, fn(array $row, string $path): BingWebmasterTrafficStatsDTO => new BingWebmasterTrafficStatsDTO(
            date: $this->date($row, $path),
            clicks: $this->integer($row, 'Clicks', $path),
            impressions: $this->integer($row, 'Impressions', $path),
        ));
    }

    /**
     * @param array<string, mixed> $decodedBody
     * @return list<BingWebmasterCrawlStatsDTO>
     * @throws BingWebmasterMalformedResponseException When a required value is missing or has another type.
     */
    public function mapCrawlStats(array $decodedBody): array
    {
        return $this->mapRows($decodedBody, fn(array $row, string $path): BingWebmasterCrawlStatsDTO => new BingWebmasterCrawlStatsDTO(
            date: $this->date($row, $path),
            crawledPages: $this->integer($row, 'CrawledPages', $path),
            pagesInIndex: $this->integer($row, 'InIndex', $path),
            inboundLinks: $this->integer($row, 'InLinks', $path),
            crawlErrors: $this->integer($row, 'CrawlErrors', $path),
            status2xxPages: $this->integer($row, 'Code2xx', $path),
            status301Pages: $this->integer($row, 'Code301', $path),
            status302Pages: $this->integer($row, 'Code302', $path),
            status4xxPages: $this->integer($row, 'Code4xx', $path),
            status5xxPages: $this->integer($row, 'Code5xx', $path),
            otherStatusPages: $this->integer($row, 'AllOtherCodes', $path),
            blockedByRobotsTxt: $this->integer($row, 'BlockedByRobotsTxt', $path),
            malwarePages: $this->integer($row, 'ContainsMalware', $path),
            // Microsoft documents these two fields, but its sample response does not have them.
            connectionTimeouts: isset($row['ConnectionTimeout']) ? $this->integer($row, 'ConnectionTimeout', $path) : null,
            dnsFailures: isset($row['DnsFailures']) ? $this->integer($row, 'DnsFailures', $path) : null,
        ));
    }

    /**
     * @param array<string, mixed> $decodedBody
     * @return list<BingWebmasterCrawlIssueDTO>
     * @throws BingWebmasterMalformedResponseException When a required value is missing or has another type.
     */
    public function mapCrawlIssues(array $decodedBody): array
    {
        return $this->mapRows($decodedBody, function (array $row, string $path): BingWebmasterCrawlIssueDTO {
            $flags = $this->integer($row, 'Issues', $path);

            return new BingWebmasterCrawlIssueDTO(
                url: $this->string($row, 'Url', $path),
                httpStatus: $this->integer($row, 'HttpCode', $path),
                issues: BingWebmasterCrawlIssueEnum::fromFlags($flags),
                issueFlags: $flags,
                inboundLinks: $this->integer($row, 'InLinks', $path),
            );
        });
    }

    /**
     * Bing puts the rows of every report in a list with the name `d`.
     *
     * @template T
     * @param array<string, mixed> $decodedBody
     * @param \Closure(array<mixed>, string): T $mapRow
     * @return list<T>
     */
    private function mapRows(array $decodedBody, \Closure $mapRow): array
    {
        $rows = $decodedBody['d'] ?? null;
        if (!is_array($rows) || !array_is_list($rows)) {
            throw BingWebmasterMalformedResponseException::forPath('d', 'a list is required');
        }

        $mapped = [];
        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                throw BingWebmasterMalformedResponseException::forPath('d.' . $index, 'an object is required');
            }
            $mapped[] = $mapRow($row, 'd.' . $index);
        }

        return $mapped;
    }

    /** @param array<mixed> $row */
    private function string(array $row, string $field, string $path): string
    {
        $value = $row[$field] ?? null;

        return is_string($value) ? $value : throw BingWebmasterMalformedResponseException::forPath("{$path}.{$field}", 'a string is required');
    }

    /** @param array<mixed> $row */
    private function integer(array $row, string $field, string $path): int
    {
        $value = $row[$field] ?? null;

        return is_int($value) ? $value : throw BingWebmasterMalformedResponseException::forPath("{$path}.{$field}", 'a whole number is required');
    }

    /** @param array<mixed> $row */
    private function number(array $row, string $field, string $path): float
    {
        $value = $row[$field] ?? null;

        return is_int($value) || is_float($value) ? (float) $value : throw BingWebmasterMalformedResponseException::forPath("{$path}.{$field}", 'a number is required');
    }

    /**
     * Bing writes a date as `/Date(1316156400000-0700)/`: the milliseconds since 1970 in UTC, and the time zone of the day.
     *
     * @param array<mixed> $row
     */
    private function date(array $row, string $path): string
    {
        if (preg_match('~\A/Date\((-?\d{1,15})([+-](?:0\d|1[0-4])[0-5]\d)?\)/\z~', $this->string($row, 'Date', $path), $parts) !== 1) {
            throw BingWebmasterMalformedResponseException::forPath($path . '.Date', 'a date such as /Date(1316156400000-0700)/ is required');
        }

        return (new \DateTimeImmutable('@' . intdiv((int) $parts[1], 1000)))
            ->setTimezone(new \DateTimeZone($parts[2] ?? '+0000'))
            ->format('Y-m-d');
    }
}
