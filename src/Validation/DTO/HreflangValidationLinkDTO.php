<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** An hreflang link as found on a page. It may hold invalid values, so that the validator can report them. */
final readonly class HreflangValidationLinkDTO implements \JsonSerializable
{
    public function __construct(
        public ?string $hreflang = null,
        public ?string $url = null,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'hreflang' => $this->hreflang,
            'url' => $this->url,
        ];
    }
}
