<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a WebSite, with its name and site search. */
final class WebSiteJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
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
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }

    /**
     * Sets the site search, and replaces every other `potentialAction`.
     *
     * @param string $targetUrlTemplate the URL with the parameter in braces, such as `https://example.com/search?q={search_term_string}`
     * @param string $searchTermParameter the name inside the braces. It is not checked.
     */
    public function setSearchAction(string $targetUrlTemplate, string $searchTermParameter = 'search_term_string'): static
    {
        return $this->set('potentialAction', [
            '@type' => 'SearchAction',
            'target' => $targetUrlTemplate,
            'query-input' => 'required name=' . $searchTermParameter,
        ]);
    }

    /**
     * `SearchAction` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $potentialAction
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPotentialAction(array|JsonLdBuilderInterface $potentialAction): static
    {
        return $this->set('potentialAction', $this->normalizeTypedValues($potentialAction, 'SearchAction'));
    }

    /**
     * @param string|array<int, string> $alternateName
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAlternateName(string|array $alternateName): static
    {
        return $this->set('alternateName', $this->requireTexts($alternateName, 'alternateName'));
    }
}
