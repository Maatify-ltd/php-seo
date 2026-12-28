<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** A sitemap index entry to check. It may hold invalid values, so that the validators can report them. */
final readonly class SitemapIndexEntryValidationInputDTO implements \JsonSerializable
{
    public function __construct(
        public ?string $loc = null,
        public ?string $lastmod = null,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'loc' => $this->loc,
            'lastmod' => $this->lastmod,
        ];
    }
}
