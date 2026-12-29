<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** An issue of one product, as Google reports it. */
final readonly class MerchantCenterItemIssueDTO implements \JsonSerializable
{
    /**
     * A value is null when Google does not send it.
     *
     * @param list<string> $applicableCountries
     */
    public function __construct(
        public ?string $code,
        public ?string $severity,
        public ?string $resolution,
        public ?string $attribute,
        public ?string $reportingContext,
        public ?string $description,
        public ?string $detail,
        public ?string $documentation,
        public array $applicableCountries,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code,
            'severity' => $this->severity,
            'resolution' => $this->resolution,
            'attribute' => $this->attribute,
            'reporting_context' => $this->reportingContext,
            'description' => $this->description,
            'detail' => $this->detail,
            'documentation' => $this->documentation,
            'applicable_countries' => $this->applicableCountries,
        ];
    }
}
