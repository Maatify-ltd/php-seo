<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** An issue that affects several products of the account, with the number of products. */
final readonly class MerchantCenterAggregateIssueDTO implements \JsonSerializable
{
    /**
     * A value is null when Google does not send it.
     *
     * @param ?string $productCount as text, as Google sends it
     */
    public function __construct(
        public ?string $code,
        public ?string $severity,
        public ?string $resolution,
        public ?string $attribute,
        public ?string $description,
        public ?string $detail,
        public ?string $documentationUri,
        public ?string $productCount,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'code' => $this->code,
            'severity' => $this->severity,
            'resolution' => $this->resolution,
            'attribute' => $this->attribute,
            'description' => $this->description,
            'detail' => $this->detail,
            'documentation_uri' => $this->documentationUri,
            'product_count' => $this->productCount,
        ];
    }
}
