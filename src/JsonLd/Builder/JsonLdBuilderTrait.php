<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** The shared behavior of the JSON-LD builders: storing properties and output as an array or JSON. */
trait JsonLdBuilderTrait
{
    /** @var array<string, mixed> */
    protected array $schema = [];

    /** @var array<int, true> The nested builders that are being resolved, by object id. */
    private array $openJsonLdBuilders = [];

    public function set(string $key, mixed $value): static
    {
        $this->schema[$key] = is_array($value) ? $this->reindexList($value) : $value;

        return $this;
    }

    public function remove(string $key): static
    {
        unset($this->schema[$key]);

        return $this;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->schema);
    }

    public function get(string $key): mixed
    {
        return $this->schema[$key] ?? null;
    }

    /**
     * Returns the properties with every nested builder as an array, without the `@context` of the nested builder. Other objects stay as given.
     *
     * @return array<string, mixed>
     * @throws JsonLdBuildException When a builder or array contains itself, or the array of one builder has more than 512 levels. toJson() also checks the levels of the whole result.
     */
    public function toArray(): array
    {
        $schema = $this->schema;
        if (JsonDepth::isTooDeep($schema)) {
            throw JsonLdBuildException::schemaContainsItself();
        }

        foreach ($schema as $key => $value) {
            $schema[$key] = $this->resolveNode($value);
        }

        return $schema;
    }

    /**
     * Removes the gaps from the keys of a list, for example after array_filter(). A gap would turn it into a JSON object.
     *
     * A string key means that the array is one node.
     *
     * @template T
     * @param array<array-key, T> $value
     * @return array<array-key, T>
     */
    protected function reindexList(array $value): array
    {
        return ListKeys::reindex($value);
    }

    /**
     * Refuses a list with a value that no property of text can hold. A number, an enum case, a node, a schema object, and a builder stay
     * as given. An array with a string key is one node, so its properties are not checked.
     *
     * @internal
     * @template T of string|array<array-key, mixed>
     * @param T $value
     * @return T
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    protected function requireTexts(string|array $value, string $property): string|array
    {
        // An array with a string key is one node, and its properties can hold any value.
        foreach (is_array($value) && array_is_list($this->reindexList($value)) ? $value : [] as $item) {
            $isObject = $item instanceof JsonLdBuilderInterface || $item instanceof \JsonSerializable || $item instanceof \BackedEnum;
            if (!is_string($item) && !is_int($item) && !is_float($item) && !is_array($item) && !$isObject) {
                throw SeoInvalidArgumentException::invalidValue($property, 'Expected a list of strings, ' . get_debug_type($item) . ' given.');
            }
        }

        return $value;
    }

    /**
     * Turns the builders inside a value into arrays, without the `@context` of a nested builder. Other objects stay as given.
     * The depth of a plain array is not checked here, so check it first, as toArray() does.
     *
     * @throws JsonLdBuildException When a builder contains itself, or its output has more than 512 levels.
     */
    protected function resolveNode(mixed $node): mixed
    {
        if ($node instanceof JsonLdBuilderInterface) {
            $id = spl_object_id($node);
            if (isset($this->openJsonLdBuilders[$id])) {
                throw JsonLdBuildException::schemaContainsItself();
            }

            $this->openJsonLdBuilders[$id] = true;
            try {
                $resolved = $node->toArray();
                unset($resolved['@context']);
                if (JsonDepth::isTooDeep($resolved)) {
                    throw JsonLdBuildException::schemaContainsItself();
                }

                foreach ($resolved as $key => $value) {
                    $resolved[$key] = $this->resolveNode($value);
                }
            } finally {
                unset($this->openJsonLdBuilders[$id]);
            }

            return $resolved;
        }

        if (is_array($node)) {
            $resolved = $this->reindexList($node);

            foreach ($resolved as $key => $value) {
                $resolved[$key] = $this->resolveNode($value);
            }

            return $resolved;
        }

        return $node;
    }

    public function toJson(int $flags = 0): string
    {
        try {
            return json_encode($this->toArray(), $flags | JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw JsonLdBuildException::encodingFailed($exception);
        }
    }
}
