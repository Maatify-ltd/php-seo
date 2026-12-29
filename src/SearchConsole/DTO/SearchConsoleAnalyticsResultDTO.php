<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The rows of one performance report. Google returns the top rows, not always all of them. */
final readonly class SearchConsoleAnalyticsResultDTO implements \JsonSerializable
{
    /**
     * @param string $providerIdentity the source of the data; the package always writes `Google Search Console`
     * @param list<SearchConsoleAnalyticsRowDTO> $rows
     * @param ?string $firstIncompleteDate the first day whose numbers can still change; Google sends it only for `dataState` `all` with the `date` dimension
     * @param ?string $firstIncompleteHour the first hour whose numbers can still change; Google sends it only for `dataState` `hourly_all` with the `hour` dimension
     * @throws SeoInvalidArgumentException when a row has another type
     */
    public function __construct(
        public string $providerIdentity,
        public array $rows,
        public ?string $responseAggregationType,
        public ?string $firstIncompleteDate,
        public ?string $firstIncompleteHour,
    ) {
        ListItems::requireInstances($rows, SearchConsoleAnalyticsRowDTO::class, 'rows');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'provider_identity' => $this->providerIdentity,
            'rows' => array_map(static fn(SearchConsoleAnalyticsRowDTO $row): array => $row->jsonSerialize(), $this->rows),
            'response_aggregation_type' => $this->responseAggregationType,
            'first_incomplete_date' => $this->firstIncompleteDate,
            'first_incomplete_hour' => $this->firstIncompleteHour,
        ];
    }
}
