<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a WebPage, with its dates, breadcrumbs, and main image. */
final class WebPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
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
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /**
     * Text becomes a `WebSite` with that URL. `WebSite` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $website
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setIsPartOf(string|array|JsonLdBuilderInterface $website): static
    {
        return $this->set('isPartOf', $this->normalizeTypedValues($website, 'WebSite', 'url'));
    }
    /**
     * Text becomes a `Thing` with that name. `Thing` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $about
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAbout(string|array|JsonLdBuilderInterface $about): static
    {
        return $this->set('about', $this->normalizeTypedValues($about, 'Thing'));
    }
    /**
     * Text becomes a `BreadcrumbList` with that `@id`. `BreadcrumbList` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $breadcrumb
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setBreadcrumb(string|array|JsonLdBuilderInterface $breadcrumb): static
    {
        return $this->set('breadcrumb', $this->normalizeTypedValues($breadcrumb, 'BreadcrumbList', '@id'));
    }
    /**
     * Text becomes an `ImageObject` with that URL. `ImageObject` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $image
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPrimaryImageOfPage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('primaryImageOfPage', $this->normalizeTypedValues($image, 'ImageObject', 'url'));
    }
    /**
     * Sets the parts that a voice assistant can read aloud, as CSS selectors such as `.headline`. Each text becomes a
     * `SpeakableSpecification`, which is also the default type of an array.
     * Google offers this feature as a beta, for English content in the United States.
     * For XPath, pass an array with `xpath`.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $speakable
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSpeakable(string|array|JsonLdBuilderInterface $speakable): static
    {
        return $this->set('speakable', $this->normalizeTypedValues($speakable, 'SpeakableSpecification', 'cssSelector'));
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDateModified(string $dateModified): static
    {
        return $this->set('dateModified', $dateModified);
    }
}
