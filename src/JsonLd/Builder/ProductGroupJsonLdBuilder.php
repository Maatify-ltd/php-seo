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

    /**
     * Text becomes a `Brand` with that name. `Brand` is also the default type of an array.
     *
     * @param string|array<int|string, mixed>|JsonLdBuilderInterface $brand
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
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

    /**
     * The properties that differ between the variants, as Schema.org URLs such as `https://schema.org/color`. The text is not checked.
     *
     * @param array<int, string> $properties
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setVariesBy(array $properties): static
    {
        return $this->set('variesBy', $this->requireTexts($properties, 'variesBy'));
    }

    /** @param array<int|string, mixed>|JsonLdBuilderInterface ...$variants */
    public function setHasVariant(array|JsonLdBuilderInterface ...$variants): static
    {
        // Unpacking an array with string keys gives those keys to the arguments.
        $variants = array_values($variants);
        if ($variants === []) {
            return $this;
        }

        if (count($variants) === 1 && is_array($variants[0]) && $variants[0] === []) {
            return $this;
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

    /** @param array<int|string, mixed>|JsonLdBuilderInterface $variant */
    public function addVariant(array|JsonLdBuilderInterface $variant): static
    {
        $variants = $this->existingValues('hasVariant');

        /** @var array<string, mixed>|JsonLdBuilderInterface $node */
        $node = $variant;
        $variant = $this->typeNodesAndKeepText($node, 'Product');

        return $this->set('hasVariant', $variants === [] ? $variant : [...$variants, $variant]);
    }

    /**
     * `AggregateRating` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /**
     * `Review` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }

    /** Google supports only `https://schema.org/SexualContentConsideration`. */
    public function setHasAdultConsideration(string $hasAdultConsideration): static
    {
        return $this->set('hasAdultConsideration', $hasAdultConsideration);
    }
}
