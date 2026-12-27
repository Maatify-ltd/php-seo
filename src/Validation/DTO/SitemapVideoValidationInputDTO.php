<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** A sitemap video to check. It may hold invalid values, so that the validators can report them. */
final readonly class SitemapVideoValidationInputDTO
{
    public function __construct(
        public ?string $thumbnailLoc = null,
        public ?string $title = null,
        public ?string $description = null,
        public ?string $contentLoc = null,
        public ?string $playerLoc = null,
        public ?int $duration = null,
        public ?string $publicationDate = null,
    ) {}
}
