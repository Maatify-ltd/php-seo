<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\CombinesMainEntity;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a SearchResultsPage, with its query and results in `mainEntity`. */
final class SearchResultsPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use CombinesMainEntity;
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'SearchResultsPage',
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
     * Replaces only the entities that this method set. Those of setQuery(), setItemListElement(), and addResult() stay.
     * Text becomes a `Thing` with that name. `Thing` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $mainEntity
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setMainEntity(string|array|JsonLdBuilderInterface $mainEntity): static
    {
        return $this->set('mainEntity', $this->normalizeTypedValues($mainEntity, 'Thing'));
    }

    /** Adds a `SearchAction` with this query to the page's `mainEntity`. A second call replaces it. */
    public function setQuery(string $query): static
    {
        return $this->addMainEntity('query', ['@type' => 'SearchAction', 'query' => $query]);
    }

    /**
     * Adds an `ItemList` with these results to the page's `mainEntity`, numbered from 1. A second call replaces it.
     * A `ListItem` is not wrapped again, but its position is overwritten.
     *
     * @param array<string, mixed>|array<int, string|array<string, mixed>|JsonLdBuilderInterface> $items a list, or one node
     * @throws SeoInvalidArgumentException When an item is not text, an array, or a builder.
     */
    public function setItemListElement(array $items): static
    {
        $normalized = [];
        foreach ($this->requireItems($items, 'itemListElement') as $item) {
            $normalized[] = $this->normalizeResult($item, count($normalized) + 1);
        }

        return $this->setResults($normalized);
    }

    /**
     * Adds a result to the `ItemList` in the page's `mainEntity`: first its URL or node, then its name.
     * A `ListItem` is not wrapped again. It gets the next position, and keeps its own name.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $item
     */
    public function addResult(string|array|JsonLdBuilderInterface $item, ?string $name = null): static
    {
        $results = $this->results();
        $results[] = $this->normalizeResult($item, count($results) + 1, $name);

        return $this->setResults($results);
    }

    /** @return list<mixed> */
    private function results(): array
    {
        $itemList = $this->addedMainEntities['itemList'] ?? null;
        $results = is_array($itemList) ? $itemList['itemListElement'] ?? null : null;

        return is_array($results) ? array_values($results) : [];
    }

    /**
     * `SearchResultsPage` has no `itemListElement`, so the results go in an `ItemList`.
     *
     * @param list<mixed> $results
     */
    private function setResults(array $results): static
    {
        return $this->addMainEntity('itemList', ['@type' => 'ItemList', 'itemListElement' => $results]);
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $item
     * @return array<string, mixed>
     */
    private function normalizeResult(string|array|JsonLdBuilderInterface $item, int $position, ?string $name = null): array
    {
        if (is_array($item) && in_array('ListItem', (array) ($item['@type'] ?? []), true)) {
            $item['position'] = $position;
            if ($name !== null && !isset($item['name'])) {
                $item['name'] = $name;
            }
            return $item;
        }
        $listItem = ['@type' => 'ListItem', 'position' => $position, 'item' => $item];
        if ($name !== null) {
            $listItem['name'] = $name;
        }
        return $listItem;
    }
}
