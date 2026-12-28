<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** A sitemap video to check. It may hold invalid values, so that the validators can report them. */
final readonly class SitemapVideoValidationInputDTO implements \JsonSerializable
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

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'thumbnail_loc' => $this->thumbnailLoc,
            'title' => $this->title,
            'description' => $this->description,
            'content_loc' => $this->contentLoc,
            'player_loc' => $this->playerLoc,
            'duration' => $this->duration,
            'publication_date' => $this->publicationDate,
        ];
    }
}
