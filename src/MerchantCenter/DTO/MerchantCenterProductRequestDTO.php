<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** The resource name of the product to read. */
final readonly class MerchantCenterProductRequestDTO
{
    public function __construct(
        public string $name,
    ) {}
}
