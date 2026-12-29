<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** A sitemap image to check. It may hold an invalid URL, so that the validators can report it. Only loc is checked. */
final readonly class SitemapImageValidationInputDTO implements \JsonSerializable
{
    public function __construct(
        public ?string $loc = null,
        public ?string $title = null,
        public ?string $caption = null,
        public ?string $geoLocation = null,
        public ?string $license = null,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'loc' => $this->loc,
            'title' => $this->title,
            'caption' => $this->caption,
            'geo_location' => $this->geoLocation,
            'license' => $this->license,
        ];
    }
}
