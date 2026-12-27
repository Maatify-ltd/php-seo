<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** The countries where a product is approved, pending, or disapproved, for one reporting context. */
final readonly class MerchantCenterDestinationStatusDTO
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
}
