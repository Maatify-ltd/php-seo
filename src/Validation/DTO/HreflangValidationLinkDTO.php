<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** An hreflang link as found on a page. It may hold invalid values, so that the validator can report them. */
final readonly class HreflangValidationLinkDTO
{
    public function __construct(
        public ?string $hreflang = null,
        public ?string $url = null,
    ) {}
}
