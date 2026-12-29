<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\SearchConsole\Contract\SearchConsoleAnalyticsTransportInterface;
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleAnalyticsFilterCriteria;
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleAnalyticsCriteria;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleAnalyticsResultDTO;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleInvalidRequestException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleTransportException;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleAnalyticsResponseMapper;

/** Reads clicks, impressions, and positions from the performance report of Search Console through your transport. */
final readonly class SearchConsoleAnalyticsService
{
    public function __construct(
        private SearchConsoleAnalyticsTransportInterface $transport,
        private SearchConsoleAnalyticsResponseMapper $responseMapper = new SearchConsoleAnalyticsResponseMapper(),
    ) {}

    /**
     * Asks Google, through your transport, for one performance report. It sends one request. Google checks which dimensions,
     * filters, and types go together, and answers a wrong combination with status 400.
     *
     * @throws SearchConsoleInvalidRequestException Before the request, when a value is wrong.
     * @throws SearchConsoleTransportException When the status of the response is not 2xx.
     * @throws \Maatify\Seo\SearchConsole\Exception\SearchConsoleMalformedResponseException When the response has another shape.
     */
    public function query(SearchConsoleAnalyticsCriteria $request): SearchConsoleAnalyticsResultDTO
    {
        $request = $this->trimmedRequest($request);
        $this->validateRequest($request);

        $response = $this->transport->query($request);
        if ($response->httpStatus < 200 || $response->httpStatus >= 300) {
            throw SearchConsoleTransportException::forHttpStatus($response->httpStatus, $response->decodedBody);
        }

        return $this->responseMapper->map($response->decodedBody, $request->dimensions);
    }

    /** The transport gets the property that was validated, without the spaces around it. An unchanged request is passed as is. */
    private function trimmedRequest(SearchConsoleAnalyticsCriteria $request): SearchConsoleAnalyticsCriteria
    {
        $siteUrl = BlankText::trimUrl($request->siteUrl);

        return $siteUrl === $request->siteUrl ? $request : new SearchConsoleAnalyticsCriteria(
            siteUrl: $siteUrl,
            startDate: $request->startDate,
            endDate: $request->endDate,
            dimensions: $request->dimensions,
            filters: $request->filters,
            type: $request->type,
            rowLimit: $request->rowLimit,
            startRow: $request->startRow,
            dataState: $request->dataState,
            aggregationType: $request->aggregationType,
            scope: $request->scope,
        );
    }

    private function validateRequest(SearchConsoleAnalyticsCriteria $request): void
    {
        // Google also has a property type for a creator profile, which only this report supports.
        if (preg_match('/\Asc-creator-profile:\S+\z/', $request->siteUrl) !== 1) {
            SearchConsoleProperty::validate($request->siteUrl);
        }

        foreach (['startDate' => $request->startDate, 'endDate' => $request->endDate] as $field => $date) {
            if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $parts) !== 1 || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                throw SearchConsoleInvalidRequestException::forField($field, 'a real date in the format YYYY-MM-DD is required');
            }
        }
        if ($request->startDate > $request->endDate) {
            throw SearchConsoleInvalidRequestException::forField('endDate', 'must not be before startDate');
        }

        $this->validateDimensions($request->dimensions);
        $this->validateFilters($request->filters);

        foreach (['type' => $request->type, 'dataState' => $request->dataState, 'aggregationType' => $request->aggregationType, 'scope' => $request->scope] as $field => $value) {
            if ($value !== null && BlankText::isBlank($value)) {
                throw SearchConsoleInvalidRequestException::forField($field, 'must be non-empty when provided');
            }
        }

        if ($request->rowLimit !== null && ($request->rowLimit < 1 || $request->rowLimit > 25_000)) {
            throw SearchConsoleInvalidRequestException::forField('rowLimit', 'must be from 1 to 25000');
        }
        // Google defines the first row as an int32.
        if ($request->startRow !== null && ($request->startRow < 0 || $request->startRow > 2_147_483_647)) {
            throw SearchConsoleInvalidRequestException::forField('startRow', 'must be from 0 to 2147483647');
        }
    }

    /** @param array<mixed> $dimensions */
    private function validateDimensions(array $dimensions): void
    {
        if (!array_is_list($dimensions)) {
            throw SearchConsoleInvalidRequestException::forField('dimensions', 'a list is required');
        }
        foreach ($dimensions as $index => $dimension) {
            if (!is_string($dimension) || BlankText::isBlank($dimension)) {
                throw SearchConsoleInvalidRequestException::forField('dimensions.' . $index, 'a dimension name is required');
            }
        }
        if (count(array_unique($dimensions)) !== count($dimensions)) {
            throw SearchConsoleInvalidRequestException::forField('dimensions', 'must not repeat a dimension');
        }
    }

    /** @param array<mixed> $filters */
    private function validateFilters(array $filters): void
    {
        if (!array_is_list($filters)) {
            throw SearchConsoleInvalidRequestException::forField('filters', 'a list is required');
        }
        foreach ($filters as $index => $filter) {
            if (!$filter instanceof SearchConsoleAnalyticsFilterCriteria) {
                throw SearchConsoleInvalidRequestException::forField('filters.' . $index, 'a SearchConsoleAnalyticsFilterCriteria is required');
            }
            // An expression can be a space, for example to find the queries of several words.
            $isEmpty = [
                'dimension' => BlankText::isBlank($filter->dimension),
                'operator' => BlankText::isBlank($filter->operator),
                'expression' => $filter->expression === '',
            ];
            foreach ($isEmpty as $field => $isFieldEmpty) {
                if ($isFieldEmpty) {
                    throw SearchConsoleInvalidRequestException::forField("filters.{$index}.{$field}", 'must be non-empty');
                }
            }
        }
    }
}
