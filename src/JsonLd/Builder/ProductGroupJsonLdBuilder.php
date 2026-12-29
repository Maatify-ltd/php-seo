<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a ProductGroup: one product with several variants, such as sizes or colors. */
final class ProductGroupJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'ProductGroup',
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

    /** @param string|array<int|string, mixed>|JsonLdBuilderInterface $brand */
    public function setBrand(string|array|JsonLdBuilderInterface $brand): static
    {
        /** @var string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $brand */
        return $this->set('brand', $this->normalizeTypedValues($brand, 'Brand'));
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    public function setProductGroupID(string $id): static
    {
        return $this->set('productGroupID', $id);
    }

    /** @param array<int, string> $properties */
    public function setVariesBy(array $properties): static
    {
        return $this->set('variesBy', $this->requireTexts($properties, 'variesBy'));
    }

    /**
     * Replaces the variants. Pass them as arguments or as one list. An empty array, or no argument, removes them.
     * `Product` is the default type of an array.
     *
     * @param array<int|string, mixed>|JsonLdBuilderInterface ...$variants
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setHasVariant(array|JsonLdBuilderInterface ...$variants): static
    {
        // Unpacking an array with string keys gives those keys to the arguments.
        $variants = array_values($variants);
        if ($variants === [] || $variants === [[]]) {
            return $this->remove('hasVariant');
        }

        $nodes = $variants;
        $first = is_array($variants[0]) ? $this->reindexList($variants[0]) : null;
        if (count($variants) === 1 && $first !== null && array_is_list($first)) {
            $nodes = $first;
        }

        /** @var list<mixed> $nodes */
        $nodes = (array) $this->typeNodesAndKeepText($nodes, 'Product');

        return $this->set('hasVariant', count($nodes) === 1 ? $nodes[0] : $nodes);
    }

    /**
     * Adds one variant, or a list of them, after the ones that are there. An empty array adds nothing.
     * `Product` is the default type of an array.
     *
     * @param array<int|string, mixed>|JsonLdBuilderInterface $variant
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function addVariant(array|JsonLdBuilderInterface $variant): static
    {
        if ($variant === []) {
            return $this;
        }

        /** @var non-empty-array<string, mixed>|non-empty-list<mixed>|JsonLdBuilderInterface $nodes */
        $nodes = $variant;
        $added = $this->typeNodesAndKeepText($nodes, 'Product');
        $variants = [...$this->existingValues('hasVariant'), ...(is_array($added) && array_is_list($added) ? $added : [$added])];

        return $this->set('hasVariant', count($variants) === 1 ? $variants[0] : $variants);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }

    public function setHasAdultConsideration(string $hasAdultConsideration): static
    {
        return $this->set('hasAdultConsideration', $hasAdultConsideration);
    }
}
