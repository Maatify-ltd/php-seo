<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\DTO;

/** The result of one URL inspection. Google describes its indexed version of the page, not the live page. */
final readonly class SearchConsoleInspectionResultDTO implements \JsonSerializable
{
    /**
     * A value is null when Google does not send it.
     *
     * @param string $providerIdentity the source of the data; the package always writes `Google Search Console`
     * @param ?SearchConsoleRichResultsResultDTO $richResultsResult null when Google reports no rich results
     */
    public function __construct(
        public string $providerIdentity,
        public ?string $inspectionResultLink,
        public SearchConsoleIndexStatusResultDTO $indexStatusResult,
        public ?SearchConsoleRichResultsResultDTO $richResultsResult,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'provider_identity' => $this->providerIdentity,
            'inspection_result_link' => $this->inspectionResultLink,
            'index_status_result' => $this->indexStatusResult->jsonSerialize(),
            'rich_results_result' => $this->richResultsResult?->jsonSerialize(),
        ];
    }
}
