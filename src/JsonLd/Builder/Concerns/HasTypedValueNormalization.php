<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder\Concerns;

use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Adds the default type to nested nodes that have none. */
trait HasTypedValueNormalization
{
    /** @var array<string, mixed> the lists that appendNormalized() wrote */
    private array $normalizedLists = [];

    /**
     * Applies the default type to one value, or to each item of a non-empty list. Text becomes a node that holds it in `$stringKey`.
     * A builder keeps its own type, and is resolved when the schema is output.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value
     * @return array<string, mixed>|list<mixed>|JsonLdBuilderInterface
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a `@list` or `@set` value contains itself or has more than 512 levels.
     */
    protected function normalizeTypedValues(string|array|JsonLdBuilderInterface $value, string $type, string $stringKey = 'name'): array|JsonLdBuilderInterface
    {
        $value = is_array($value) ? $this->reindexList($value) : $value;
        if (is_array($value) && $value !== [] && array_is_list($value)) {
            $this->refuseEmptyItems($value, $type);

            return array_map(function (mixed $item) use ($type, $stringKey): mixed {
                if (is_string($item)) {
                    return $this->normalizeTypedValue($item, $type, $stringKey);
                }

                if (!is_array($item)) {
                    return $item;
                }

                /** @var array<string, mixed> $item */
                return $this->defaultTypedValue($item, $type);
            }, $value);
        }

        /** @var string|array<string, mixed>|JsonLdBuilderInterface $value */
        return $this->normalizeTypedValue($value, $type, $stringKey);
    }

    /**
     * Applies the default type to nodes, for a property that also accepts plain text.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value
     * @return string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a `@list` or `@set` value contains itself or has more than 512 levels.
     */
    protected function typeNodesAndKeepText(string|array|JsonLdBuilderInterface $value, string $type): string|array|JsonLdBuilderInterface
    {
        if (is_string($value)) {
            return $value;
        }

        $value = is_array($value) ? $this->reindexList($value) : $value;
        if (is_array($value) && $value !== [] && array_is_list($value)) {
            $this->refuseEmptyItems($value, $type);

            return array_map(function (mixed $item) use ($type): mixed {
                if (!is_array($item)) {
                    return $item;
                }

                /** @var array<string, mixed> $item */
                return $this->defaultTypedValue($item, $type);
            }, $value);
        }

        /** @var array<string, mixed>|JsonLdBuilderInterface $value */
        return $this->normalizeTypedValues($value, $type);
    }

    /**
     * Adds `Offer` to offers without a type, or `AggregateOffer` when they have a property that only that type has. Leaves out the empty offers of a list.
     *
     * @param array<array-key, mixed>|JsonLdBuilderInterface $offers
     * @return string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a `@list` or `@set` value contains itself or has more than 512 levels.
     */
    protected function typeOffers(array|JsonLdBuilderInterface $offers): string|array|JsonLdBuilderInterface
    {
        if (is_array($offers)) {
            $offers = $this->reindexList($offers);
            $offers = array_is_list($offers) ? array_map($this->typeAggregateOffer(...), array_values(array_filter($offers, static fn(mixed $offer): bool => $offer !== []))) : $this->typeAggregateOffer($offers);
        }

        /** @var array<string, mixed>|list<mixed>|JsonLdBuilderInterface $offers */
        return $this->typeNodesAndKeepText($offers, 'Offer');
    }

    /**
     * Replaces the offers. An empty array removes them.
     *
     * @param array<array-key, mixed>|JsonLdBuilderInterface $offers
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a `@list` or `@set` value contains itself or has more than 512 levels.
     */
    protected function replaceOffers(array|JsonLdBuilderInterface $offers): static
    {
        $offers = $this->typeOffers($offers);

        return $offers === [] ? $this->remove('offers') : $this->set('offers', $offers);
    }

    /**
     * Reads what addOffer() takes: one offer, or a list of them.
     *
     * @param array<array-key, mixed>|JsonLdBuilderInterface $offer
     * @return list<mixed>
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a `@list` or `@set` value contains itself or has more than 512 levels.
     */
    protected function offersToAdd(array|JsonLdBuilderInterface $offer): array
    {
        $offers = $this->typeOffers($offer);

        return is_array($offers) && array_is_list($offers) ? $offers : [$offers];
    }

    private function typeAggregateOffer(mixed $offer): mixed
    {
        if (!is_array($offer)) {
            return $offer;
        }

        /** @var array<string, mixed> $offer */
        if ($this->isContainer($offer)) {
            return $this->mapContainer($offer, fn(array $item): array => (array) $this->typeAggregateOffer($item));
        }

        return isset($offer['lowPrice']) || isset($offer['highPrice']) || isset($offer['offerCount']) ? $this->defaultTypedValue($offer, 'AggregateOffer') : $offer;
    }

    /**
     * Applies the default type to one value. Text becomes a node that holds it in `$stringKey`, and a builder stays as given.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $value
     * @return array<string, mixed>|JsonLdBuilderInterface
     * @throws JsonLdBuildException When a `@list` or `@set` value contains itself or has more than 512 levels.
     */
    protected function normalizeTypedValue(string|array|JsonLdBuilderInterface $value, string $type, string $stringKey): array|JsonLdBuilderInterface
    {
        if ($value instanceof JsonLdBuilderInterface) {
            return $value;
        }

        if (is_string($value)) {
            return ['@type' => $type, $stringKey => $value];
        }

        return $this->defaultTypedValue($value, $type);
    }

    /**
     * Adds the default type to a step, to its image, and to the steps of a `HowToSection`.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $step
     * @return array<string, mixed>|JsonLdBuilderInterface
     * @throws SeoInvalidArgumentException When a list in the step holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    protected function typeStep(array|JsonLdBuilderInterface $step): array|JsonLdBuilderInterface
    {
        if (!is_array($step)) {
            return $step;
        }

        if ($this->isContainer($step)) {
            return $this->mapContainer($step, function (array $item): array {
                /** @var array<string, mixed> $item */
                return (array) $this->typeStep($item);
            });
        }

        if (JsonDepth::isTooDeep($step)) {
            throw JsonLdBuildException::schemaContainsItself();
        }

        if (is_array($step['image'] ?? null)) {
            /** @var array<string, mixed>|list<mixed> $image */
            $image = $step['image'];
            $step['image'] = $this->typeNodesAndKeepText($image, 'ImageObject');
        }

        if (in_array('HowToSection', (array) ($step['@type'] ?? []), true) && is_array($step['itemListElement'] ?? null)) {
            $steps = $this->reindexList($step['itemListElement']);
            if (array_is_list($steps)) {
                $this->refuseEmptyItems($steps, 'HowToStep');
            }

            $type = function (mixed $item): mixed {
                if (!is_array($item)) {
                    return $item;
                }

                /** @var array<string, mixed> $item */
                return $this->typeStep($item);
            };
            $step['itemListElement'] = array_is_list($steps) ? array_map($type, $steps) : $type($steps);
        }

        return $this->defaultTypedValue($step, 'HowToStep');
    }

    /**
     * Refuses null, booleans, and unknown objects in a list, because no entity, text, or number has such a value.
     *
     * @param list<mixed> $items
     * @throws SeoInvalidArgumentException When a value is one of these.
     */
    private function refuseEmptyItems(array $items, string $type): void
    {
        foreach ($items as $item) {
            if ($item === null || is_bool($item) || (is_object($item) && !$item instanceof JsonLdBuilderInterface && !$item instanceof \JsonSerializable && !$item instanceof \BackedEnum)) {
                throw SeoInvalidArgumentException::invalidValue("list of {$type} values", 'Expected strings, arrays, and builders, ' . get_debug_type($item) . ' given.');
            }
        }
    }

    /**
     * PHP checks only that a list is an array, so its values are checked here. An array with a string key is one node, so
     * it becomes a list with that node.
     *
     * @param array<array-key, mixed> $items
     * @return list<string|array<string, mixed>|JsonLdBuilderInterface>
     * @throws SeoInvalidArgumentException When a value is not text, an array, or a builder.
     */
    private function requireItems(array $items, string $property): array
    {
        $checked = [];
        foreach (array_is_list($this->reindexList($items)) ? $items : [$items] as $item) {
            if (!is_string($item) && !is_array($item) && !$item instanceof JsonLdBuilderInterface) {
                throw SeoInvalidArgumentException::invalidValue($property, 'Expected a list of strings, arrays, and builders, ' . get_debug_type($item) . ' given.');
            }

            /** @var string|array<string, mixed>|JsonLdBuilderInterface $item */
            $checked[] = $item;
        }

        return $checked;
    }

    /**
     * Returns everything that a property holds now as a list, so that a new value can be added to it.
     *
     * @return list<mixed>
     */
    protected function existingValues(string $key): array
    {
        $current = $this->get($key);
        if (!is_array($current)) {
            return $current === null ? [] : [$current];
        }
        if (array_is_list($current)) {
            return $current;
        }

        // A string key means that the array is one node.
        return array_filter(array_keys($current), is_string(...)) === [] ? array_values($current) : [$current];
    }

    /**
     * Adds a value to a list whose other values also need the default type, because set() can write any value.
     * The list of the last call is kept, so that only a list that changed since then is normalized again.
     *
     * @param callable(mixed): mixed $normalize
     */
    private function appendNormalized(string $key, mixed $value, callable $normalize): static
    {
        if (!isset($this->normalizedLists[$key]) || $this->normalizedLists[$key] !== $this->get($key)) {
            $this->set($key, array_map($normalize, $this->existingValues($key)));
        }

        unset($this->normalizedLists[$key]);
        $this->appendValue($key, $value);
        $this->normalizedLists[$key] = $this->get($key);

        return $this;
    }

    private function appendValue(string $key, mixed $value): static
    {
        $current = $this->schema[$key] ?? null;
        if (!is_array($current) || !array_is_list($current)) {
            return $this->set($key, [...$this->existingValues($key), $value]);
        }

        // With no second copy of the list, PHP adds to it in place, so a long list stays fast. The key keeps its place.
        $this->schema[$key] = null;
        $current[] = $value;
        $this->schema[$key] = $current;

        return $this;
    }

    /**
     * Adds the default type to a node that has none.
     * An empty value describes nothing, and a node with only an `@id` refers to a node that has its own type.
     * A list is not a node, so a list inside a list stays as given.
     * An object with `@value`, `@list`, or `@set` is not a node, so it cannot have an entity type. The nodes inside
     * `@list` and `@set` get the type instead, and text inside them stays as given.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $value
     * @return array<string, mixed>|JsonLdBuilderInterface
     * @throws JsonLdBuildException When a `@list` or `@set` value contains itself or has more than 512 levels.
     */
    protected function defaultTypedValue(array|JsonLdBuilderInterface $value, string $type): array|JsonLdBuilderInterface
    {
        if (is_array($value) && $this->isContainer($value)) {
            return $this->mapContainer($value, function (array $item) use ($type): array {
                /** @var array<string, mixed> $item */
                return (array) $this->defaultTypedValue($item, $type);
            });
        }

        if (is_array($value) && !array_is_list($this->reindexList($value)) && array_keys($value) !== ['@id'] && !isset($value['@type']) && array_intersect(['@value', '@list', '@set'], array_keys($value)) === []) {
            $value['@type'] = $type;
        }

        return $value;
    }

    /**
     * Whether the value only holds the values of a property, in `@list` or `@set`.
     *
     * @param array<array-key, mixed> $value
     */
    protected function isContainer(array $value): bool
    {
        $keys = array_values(array_diff(array_keys($value), ['@index']));

        return $keys === ['@list'] || $keys === ['@set'];
    }

    /**
     * Changes each array inside a `@list` or `@set` container, whether it holds one value or a list. A list directly inside a list is
     * not a node, so it stays as given.
     *
     * @param array<string, mixed> $container
     * @param callable(array<array-key, mixed>): array<array-key, mixed> $change
     * @return array<string, mixed>
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    protected function mapContainer(array $container, callable $change): array
    {
        if (JsonDepth::isTooDeep($container)) {
            throw JsonLdBuildException::schemaContainsItself();
        }

        $keyword = array_key_exists('@list', $container) ? '@list' : '@set';
        $content = $container[$keyword];
        if (is_array($content)) {
            $content = $this->reindexList($content);
            $container[$keyword] = array_is_list($content)
                ? array_map(fn(mixed $item): mixed => is_array($item) && !array_is_list($this->reindexList($item)) ? $change($item) : $item, $content)
                : $change($content);
        }

        return $container;
    }
}
