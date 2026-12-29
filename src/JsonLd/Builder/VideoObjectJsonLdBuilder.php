<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a VideoObject: a video on the page, with its thumbnail and dates. */
final class VideoObjectJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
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
    /**
     * @param string|array<int, string> $thumbnailUrl
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setThumbnailUrl(string|array $thumbnailUrl): static
    {
        return $this->set('thumbnailUrl', $this->requireTexts($thumbnailUrl, 'thumbnailUrl'));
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
    public function setContentUrl(string $contentUrl): static
    {
        return $this->set('contentUrl', $contentUrl);
    }
    public function setEmbedUrl(string $embedUrl): static
    {
        return $this->set('embedUrl', $embedUrl);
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
    public function setTranscript(string $transcript): static
    {
        return $this->set('transcript', $transcript);
    }
    /**
     * @param array<int, string> $regionsAllowed
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setRegionsAllowed(array $regionsAllowed): static
    {
        return $this->set('regionsAllowed', $this->requireTexts($regionsAllowed, 'regionsAllowed'));
    }

    public function addRegionAllowed(string $regionCode): static
    {
        return $this->appendValue('regionsAllowed', $regionCode);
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

    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setExpires(string $expires): static
    {
        return $this->set('expires', $expires);
    }

    /**
     * `Clip` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasPart
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setHasPart(array|JsonLdBuilderInterface $hasPart): static
    {
        return $this->set('hasPart', $this->normalizeTypedValues($hasPart, 'Clip'));
    }

    /**
     * `SeekToAction` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $potentialAction
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPotentialAction(array|JsonLdBuilderInterface $potentialAction): static
    {
        return $this->set('potentialAction', $this->normalizeTypedValues($potentialAction, 'SeekToAction'));
    }

    /**
     * `BroadcastEvent` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publication
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPublication(array|JsonLdBuilderInterface $publication): static
    {
        return $this->set('publication', $this->normalizeTypedValues($publication, 'BroadcastEvent'));
    }

    /**
     * `InteractionCounter` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $interactionStatistic
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setInteractionStatistic(array|JsonLdBuilderInterface $interactionStatistic): static
    {
        return $this->set('interactionStatistic', $this->normalizeTypedValues($interactionStatistic, 'InteractionCounter'));
    }

    /**
     * @param string|array<int, string> $ineligibleRegion
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setIneligibleRegion(string|array $ineligibleRegion): static
    {
        return $this->set('ineligibleRegion', $this->requireTexts($ineligibleRegion, 'ineligibleRegion'));
    }
}
