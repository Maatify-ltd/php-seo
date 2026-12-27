<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** A sitemap image to check. It may hold invalid values, so that the validators can report them. */
final readonly class SitemapImageValidationInputDTO
{
    public function __construct(
        public ?string $loc = null,
        public ?string $title = null,
        public ?string $caption = null,
        public ?string $geoLocation = null,
        public ?string $license = null,
    ) {}
}
