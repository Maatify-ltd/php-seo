<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a MusicAlbum, with its artist and tracks. */
final class MusicAlbumJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'MusicAlbum',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }
    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }
    /**
     * @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /**
     * Text becomes a `MusicGroup` with that name. `MusicGroup` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $artist
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setByArtist(string|array|JsonLdBuilderInterface $artist): static
    {
        return $this->set('byArtist', $this->normalizeTypedValues($artist, 'MusicGroup'));
    }
    /** The Schema.org URL of the type, such as `https://schema.org/StudioAlbum`. A short name is not changed to a URL. */
    public function setAlbumProductionType(string $albumProductionType): static
    {
        return $this->set('albumProductionType', $albumProductionType);
    }
    /** The Schema.org URL of the type, such as `https://schema.org/AlbumRelease`. A short name is not changed to a URL. */
    public function setAlbumReleaseType(string $albumReleaseType): static
    {
        return $this->set('albumReleaseType', $albumReleaseType);
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    /**
     * @param string|array<int, string> $genre
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setGenre(string|array $genre): static
    {
        return $this->set('genre', $this->requireTexts($genre, 'genre'));
    }
    /**
     * Replaces the tracks. A text in the list becomes a `MusicRecording` with that name. `MusicRecording` is also the default type of an array.
     *
     * @param array<string, mixed>|array<int, string|array<string, mixed>|JsonLdBuilderInterface> $tracks a list, or one node
     * @throws SeoInvalidArgumentException When an item is not text, an array, or a builder.
     */
    public function setTracks(array $tracks): static
    {
        /** @var list<array<string, mixed>|JsonLdBuilderInterface> $normalizedTracks */
        $normalizedTracks = [];
        foreach ($this->requireItems($tracks, 'track') as $track) {
            $normalizedTracks[] = $this->normalizeTrack($track);
        }

        return $this->set('track', $normalizedTracks);
    }
    /**
     * Adds one track. Text becomes a `MusicRecording` with that name. `MusicRecording` is also the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $track
     */
    public function addTrack(string|array|JsonLdBuilderInterface $track): static
    {
        return $this->appendValue('track', $this->normalizeTrack($track));
    }
    public function setNumTracks(int $numTracks): static
    {
        return $this->set('numTracks', $numTracks);
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $track
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    private function normalizeTrack(string|array|JsonLdBuilderInterface $track): array|JsonLdBuilderInterface
    {
        return $this->normalizeTypedValue($track, 'MusicRecording', 'name');
    }
}
