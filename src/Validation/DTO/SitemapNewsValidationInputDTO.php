<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** A sitemap news entry to check. It may hold invalid values, so that the validators can report them. */
final readonly class SitemapNewsValidationInputDTO
{
    public function __construct(
        public ?string $publicationName = null,
        public ?string $publicationLanguage = null,
        public ?string $publicationDate = null,
        public ?string $title = null,
        public ?string $access = null,
        public ?string $genres = null,
        public ?string $keywords = null,
        public ?string $stockTickers = null,
    ) {}
}
