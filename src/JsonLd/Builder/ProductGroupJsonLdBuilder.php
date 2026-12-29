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
        $nodes = $this->variantNodes(count($variants) === 1 ? $variants[0] : $variants);
        if ($nodes === []) {
            return $this->remove('hasVariant');
        }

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
        $added = $this->variantNodes($variant);
        if ($added === []) {
            return $this;
        }

        $variants = [...$this->existingValues('hasVariant'), ...$added];

        return $this->set('hasVariant', count($variants) === 1 ? $variants[0] : $variants);
    }

    /**
     * Reads one variant, or a list of them, without the empty ones.
     *
     * @param array<array-key, mixed>|JsonLdBuilderInterface $variants
     * @return list<mixed>
     */
    private function variantNodes(array|JsonLdBuilderInterface $variants): array
    {
        if (is_array($variants)) {
            $variants = $this->reindexList($variants);
        }

        $list = is_array($variants) && array_is_list($variants) ? $variants : [$variants];
        $list = array_values(array_filter($list, static fn(mixed $variant): bool => $variant !== []));

        return array_values((array) $this->typeNodesAndKeepText($list, 'Product'));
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
