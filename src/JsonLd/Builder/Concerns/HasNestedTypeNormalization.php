<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder\Concerns;

use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Adds the missing types at every level of a nested node. */
trait HasNestedTypeNormalization
{
    use HasTypedValueNormalization;

    /**
     * Applies the default type to a node or a list of nodes, and then to the nodes inside them. Text stays as given.
     *
     * A builder keeps its own content, so set the types inside that builder yourself.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value
     * @param array<string, array<string, string>> $parts for each type, the default type of each property that holds nodes
     * @return string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    private function normalizeNestedTypes(array|JsonLdBuilderInterface $value, string $type, array $parts): string|array|JsonLdBuilderInterface
    {
        if (is_array($value) && JsonDepth::isTooDeep($value)) {
            throw JsonLdBuildException::schemaContainsItself();
        }

        $value = $this->typeNodesAndKeepText($value, $type);

        return is_array($value) ? $this->normalizeParts($value, $type, $parts) : $value;
    }

    /**
     * A node with another type, such as a subtype, gets the parts of the default type.
     *
     * @param array<string, mixed>|list<mixed> $value
     * @param array<string, array<string, string>> $parts
     * @return array<string, mixed>|list<mixed>
     */
    private function normalizeParts(array $value, string $defaultType, array $parts): array
    {
        $normalize = function (array $item) use ($defaultType, $parts): array {
            /** @var array<string, mixed>|list<mixed> $item */
            return $this->normalizeParts($item, $defaultType, $parts);
        };

        if (array_is_list($value)) {
            // A list inside the list is not a node, so it stays as given.
            return array_map(fn(mixed $item): mixed => is_array($item) && !array_is_list($this->reindexList($item)) ? $normalize($item) : $item, $value);
        }

        /** @var array<string, mixed> $value */
        if ($this->isContainer($value)) {
            return $this->mapContainer($value, $normalize);
        }

        $types = array_filter((array) ($value['@type'] ?? []), static fn(mixed $type): bool => is_string($type) && isset($parts[$type]));
        foreach ($types === [] ? [$defaultType] : $types as $type) {
            foreach ($parts[$type] ?? [] as $property => $partType) {
                $part = $value[$property] ?? null;
                if (is_array($part)) {
                    /** @var array<string, mixed>|list<mixed> $part */
                    $value[$property] = $this->normalizeNestedTypes($part, $partType, $parts);
                }
            }
        }

        return $value;
    }
}
