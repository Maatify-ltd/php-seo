<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Criteria;

/** One performance report: the property, the dates, and how to group and filter the rows. */
final readonly class SearchConsoleAnalyticsCriteria
{
    /**
     * A null value or an empty list is not sent, so Google uses its own default.
     *
     * @param string $siteUrl the property as Search Console names it: a URL with a slash at its end, `sc-domain:example.com`,
     *   or a creator profile, which starts with `sc-creator-profile:`
     *
     * @param string $startDate the first day, as `YYYY-MM-DD` in the time zone of California
     * @param string $endDate the last day, which is included
     * @param list<string> $dimensions `query`, `page`, `country`, `device`, `searchAppearance`, `date`, `hour`, or `brandedClassification`
     * @param list<SearchConsoleAnalyticsFilterCriteria> $filters a row must match all of them
     * @param ?string $type `web` (the default of Google), `image`, `video`, `news`, `discover`, `googleNews`, or `webMultimodal`
     * @param ?int $rowLimit from 1 to 25000; the default of Google is 1000
     * @param ?int $startRow the number of rows to skip, from 0 to 2147483647, to read the next page of a long report
     * @param ?string $dataState `final` (the default of Google), `all` to include fresh data, or `hourly_all` to group by hour
     * @param ?string $aggregationType `auto` (the default of Google), `byPage`, `byProperty`, or `byNewsShowcasePanel`
     * @param ?string $scope `overall` (the default of Google) or `generativeAi`
     */
    public function __construct(
        public string $siteUrl,
        public string $startDate,
        public string $endDate,
        public array $dimensions = [],
        public array $filters = [],
        public ?string $type = null,
        public ?int $rowLimit = null,
        public ?int $startRow = null,
        public ?string $dataState = null,
        public ?string $aggregationType = null,
        public ?string $scope = null,
    ) {}

    /**
     * Returns the JSON body of the request. `siteUrl` belongs to the address of the request, not to its body.
     *
     * @return array<string, mixed>
     */
    public function toRequestBody(): array
    {
        $body = [
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'dimensions' => $this->dimensions === [] ? null : $this->dimensions,
            'dimensionFilterGroups' => $this->filters === [] ? null : [[
                'groupType' => 'and',
                'filters' => array_map(static fn(SearchConsoleAnalyticsFilterCriteria $filter): array => $filter->toRequestBody(), $this->filters),
            ]],
            'type' => $this->type,
            'rowLimit' => $this->rowLimit,
            'startRow' => $this->startRow,
            'dataState' => $this->dataState,
            'aggregationType' => $this->aggregationType,
            'scope' => $this->scope,
        ];

        return array_filter($body, static fn(mixed $value): bool => $value !== null);
    }
}
