<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds an ItemList: an ordered list of items or page URLs. */
final class ItemListJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'itemListElement' => [],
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
     * Adds an item: first its URL or node, then its name. The `addItem()` of BreadcrumbJsonLdBuilder takes the name first.
     * A `ListItem` is not wrapped again. It gets the next position, and keeps its own name.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $item
     */
    public function addItem(string|array|JsonLdBuilderInterface $item, ?string $name = null): static
    {
        return $this->appendValue('itemListElement', $this->normalizeItem($item, count($this->existingValues('itemListElement')) + 1, $name));
    }

    /**
     * Adds a list item that holds only its position and the URL of its page. Google documents this form for a summary page
     * whose items each have a page of their own. Text given to addItem() is written as `item` instead.
     */
    public function addItemUrl(string $url): static
    {
        return $this->addItem(['@type' => 'ListItem', 'url' => $url]);
    }

    /**
     * Replaces the items, and numbers them from 1. A `ListItem` is not wrapped again, but its position is overwritten.
     *
     * @param array<string, mixed>|array<int, string|array<string, mixed>|JsonLdBuilderInterface> $items a list, or one node
     * @throws SeoInvalidArgumentException When an item is not text, an array, or a builder.
     */
    public function setItems(array $items): static
    {
        $normalized = [];
        foreach ($this->requireItems($items, 'itemListElement') as $item) {
            $normalized[] = $this->normalizeItem($item, count($normalized) + 1);
        }
        return $this->set('itemListElement', $normalized);
    }

    public function clearItems(): static
    {
        return $this->set('itemListElement', []);
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $item
     * @return array<string, mixed>
     */
    private function normalizeItem(string|array|JsonLdBuilderInterface $item, int $position, ?string $name = null): array
    {
        if (is_string($item)) {
            $listItem = ['@type' => 'ListItem', 'position' => $position, 'item' => $item];
            if ($name !== null) {
                $listItem['name'] = $name;
            }
            return $listItem;
        }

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
