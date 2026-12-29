<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/**
 * A sitemap news entry to check. It may hold invalid values, so that the validators can report them. The access, genres,
 * keywords, and stock tickers are not checked.
 */
final readonly class SitemapNewsValidationInputDTO implements \JsonSerializable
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

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'publication_name' => $this->publicationName,
            'publication_language' => $this->publicationLanguage,
            'publication_date' => $this->publicationDate,
            'title' => $this->title,
            'access' => $this->access,
            'genres' => $this->genres,
            'keywords' => $this->keywords,
            'stock_tickers' => $this->stockTickers,
        ];
    }
}
