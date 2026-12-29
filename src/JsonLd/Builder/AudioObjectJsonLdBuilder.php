<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds an AudioObject: an audio file. */
final class AudioObjectJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'AudioObject',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    public function setContentUrl(string $contentUrl): static
    {
        return $this->set('contentUrl', $contentUrl);
    }
    public function setEmbedUrl(string $embedUrl): static
    {
        return $this->set('embedUrl', $embedUrl);
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setUploadDate(string $uploadDate): static
    {
        return $this->set('uploadDate', $uploadDate);
    }
    /** A duration in ISO 8601 format, such as `PT3M20S`. The text is not checked. */
    public function setDuration(string $duration): static
    {
        return $this->set('duration', $duration);
    }
    public function setTranscript(string $transcript): static
    {
        return $this->set('transcript', $transcript);
    }
    public function setEncodingFormat(string $encodingFormat): static
    {
        return $this->set('encodingFormat', $encodingFormat);
    }
    /**
     * Text becomes a `Person` with that name. `Person` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $creator
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setCreator(string|array|JsonLdBuilderInterface $creator): static
    {
        return $this->set('creator', $this->normalizeTypedValues($creator, 'Person'));
    }
    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }
}
