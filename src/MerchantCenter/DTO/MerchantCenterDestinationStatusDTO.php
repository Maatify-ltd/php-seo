<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** The countries where a product is approved, pending, or disapproved, for one reporting context. */
final readonly class MerchantCenterDestinationStatusDTO implements \JsonSerializable
{
    /**
     * @param list<string> $approvedCountries
     * @param list<string> $pendingCountries
     * @param list<string> $disapprovedCountries
     */
    public function __construct(
        public string $reportingContext,
        public array $approvedCountries,
        public array $pendingCountries,
        public array $disapprovedCountries,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'reporting_context' => $this->reportingContext,
            'approved_countries' => $this->approvedCountries,
            'pending_countries' => $this->pendingCountries,
            'disapproved_countries' => $this->disapprovedCountries,
        ];
    }
}
