<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Mapper;

use Maatify\Seo\SearchConsole\DTO\SearchConsoleAnalyticsResultDTO;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleAnalyticsRowDTO;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleMalformedResponseException;

/** Turns a decoded Search Analytics response into a result DTO. */
final class SearchConsoleAnalyticsResponseMapper
{
    /**
     * A response without `rows` is a report without rows. A response with `error` throws.
     *
     * @param array<string, mixed> $decodedProviderResponse
     * @param list<string> $dimensions the dimensions of the request, in the same order
     * @throws SearchConsoleMalformedResponseException When a required value is missing or has another type.
     */
    public function map(array $decodedProviderResponse, array $dimensions): SearchConsoleAnalyticsResultDTO
    {
        // An empty object is a report without rows. An error object is not a report.
        if (isset($decodedProviderResponse['error'])) {
            throw SearchConsoleMalformedResponseException::forPath('error', 'a report is required, not an error');
        }

        $rows = $decodedProviderResponse['rows'] ?? [];
        if (!is_array($rows) || !array_is_list($rows)) {
            throw SearchConsoleMalformedResponseException::forPath('rows', 'a list is required');
        }

        $metadata = $decodedProviderResponse['metadata'] ?? [];
        if (!is_array($metadata) || ($metadata !== [] && array_is_list($metadata))) {
            throw SearchConsoleMalformedResponseException::forPath('metadata', 'an object is required');
        }

        $mappedRows = [];
        foreach ($rows as $index => $row) {
            $mappedRows[] = $this->mapRow($row, $dimensions, 'rows.' . $index);
        }

        // The Google guide names these fields in snake case, and its API definition in camel case.
        return new SearchConsoleAnalyticsResultDTO(
            providerIdentity: 'Google Search Console',
            rows: $mappedRows,
            responseAggregationType: $this->optionalString($decodedProviderResponse['responseAggregationType'] ?? null, 'responseAggregationType'),
            firstIncompleteDate: $this->optionalString($metadata['firstIncompleteDate'] ?? $metadata['first_incomplete_date'] ?? null, 'metadata.firstIncompleteDate'),
            firstIncompleteHour: $this->optionalString($metadata['firstIncompleteHour'] ?? $metadata['first_incomplete_hour'] ?? null, 'metadata.firstIncompleteHour'),
        );
    }

    /**
     * Google can leave out a number that is zero, so missing clicks, impressions, and ctr are 0. A missing position stays null.
     *
     * @param list<string> $dimensions
     */
    private function mapRow(mixed $row, array $dimensions, string $path): SearchConsoleAnalyticsRowDTO
    {
        if (!is_array($row) || ($row !== [] && array_is_list($row))) {
            throw SearchConsoleMalformedResponseException::forPath($path, 'an object is required');
        }

        $keys = $row['keys'] ?? [];
        if (!is_array($keys) || !array_is_list($keys) || count($keys) !== count($dimensions)) {
            throw SearchConsoleMalformedResponseException::forPath($path . '.keys', 'a list with one value for each requested dimension is required');
        }

        $values = [];
        foreach ($keys as $index => $key) {
            if (!is_string($key)) {
                throw SearchConsoleMalformedResponseException::forPath($path . '.keys.' . $index, 'a string is required');
            }
            $values[$dimensions[$index]] = $key;
        }

        // A JSON API of Google can leave out a number that is zero. A missing position means that there is none.
        return new SearchConsoleAnalyticsRowDTO(
            keys: $values,
            clicks: $this->optionalNumber($row['clicks'] ?? null, $path . '.clicks') ?? 0.0,
            impressions: $this->optionalNumber($row['impressions'] ?? null, $path . '.impressions') ?? 0.0,
            ctr: $this->optionalNumber($row['ctr'] ?? null, $path . '.ctr') ?? 0.0,
            position: $this->optionalNumber($row['position'] ?? null, $path . '.position'),
        );
    }

    private function optionalNumber(mixed $value, string $path): ?float
    {
        if ($value !== null && !is_int($value) && !is_float($value)) {
            throw SearchConsoleMalformedResponseException::forPath($path, 'a number is required');
        }

        return $value === null ? null : (float) $value;
    }

    private function optionalString(mixed $value, string $path): ?string
    {
        if ($value !== null && !is_string($value)) {
            throw SearchConsoleMalformedResponseException::forPath($path, 'a string is required');
        }

        return $value;
    }
}
