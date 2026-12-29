<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Adapter\Spatie;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;

/** Converts `spatie/schema-org` objects to schema DTOs. That package is optional. */
final class SpatieSchemaAdapter
{
    /**
     * Tells whether the object can be read as a schema, by calling its toArray(), jsonSerialize(), or toScript(). The class does not
     * matter. Another exception that the object throws is not caught.
     */
    public function supports(object $schema): bool
    {
        try {
            $this->extractSchemaArray($schema);
            return true;
        } catch (SeoInvalidArgumentException) {
            return false;
        }
    }

    /** Converts one object. An object that cannot be read as a schema throws SeoInvalidArgumentException. */
    public function toJsonLdSchemaDTO(object $schema): JsonLdSchemaDTO
    {
        return new JsonLdSchemaDTO($this->extractSchemaArray($schema));
    }

    /**
     * Converts each object, in the same order. The keys are not kept.
     *
     * @param array<mixed> $schemas
     * @return list<JsonLdSchemaDTO>
     * @throws SeoInvalidArgumentException When an entry is not an object, or cannot be read as a schema.
     */
    public function toJsonLdSchemaDTOs(array $schemas): array
    {
        $dtoList = [];

        foreach ($schemas as $index => $schema) {
            if (!is_object($schema)) {
                throw SeoInvalidArgumentException::invalidSchemaEntry('schemas[' . $index . ']');
            }

            $dtoList[] = $this->toJsonLdSchemaDTO($schema);
        }

        return $dtoList;
    }

    /**
     * Reads the schema from toArray(), then jsonSerialize(), then toScript(). The first one that gives a schema is used.
     *
     * @return array<string, mixed>
     * @throws SeoInvalidArgumentException When none of them gives a schema.
     */
    private function extractSchemaArray(object $schema): array
    {
        if (method_exists($schema, 'toArray')) {
            $arraySchema = $this->normalizeSchemaArray($schema->toArray());
            if ($arraySchema !== null) {
                return $arraySchema;
            }
        }

        if (method_exists($schema, 'jsonSerialize')) {
            $arraySchema = $this->normalizeSchemaArray($schema->jsonSerialize());
            if ($arraySchema !== null) {
                return $arraySchema;
            }
        }

        if (method_exists($schema, 'toScript')) {
            $arraySchema = $this->schemaArrayFromScript($schema->toScript());
            if ($arraySchema !== null) {
                return $arraySchema;
            }
        }

        throw SeoInvalidArgumentException::invalidSchemaEntry('schema');
    }

    /**
     * Returns null for a value that is not one schema: another type, an empty array, a list, or an array with a number as a key.
     *
     * @return array<string, mixed>|null
     */
    private function normalizeSchemaArray(mixed $schema): ?array
    {
        if (!is_array($schema) || $schema === [] || array_is_list($schema)) {
            return null;
        }

        foreach (array_keys($schema) as $key) {
            if (!is_string($key)) {
                return null;
            }
        }

        /** @var array<string, mixed> $schema */
        return $schema;
    }

    /**
     * Reads the schema from a `<script>` tag. Returns null for text without one valid schema.
     *
     * @return array<string, mixed>|null
     */
    private function schemaArrayFromScript(mixed $script): ?array
    {
        if (!is_string($script) || trim($script) === '') {
            return null;
        }

        $json = $this->extractJsonFromScript($script);
        if ($json === null) {
            return null;
        }

        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return $this->normalizeSchemaArray($decoded);
    }

    /** Returns the text of the first JSON-LD script, or the whole text when it is already a JSON object. Returns null when there is none. */
    private function extractJsonFromScript(string $script): ?string
    {
        $trimmed = trim($script);

        if (str_starts_with($trimmed, '{')) {
            return $trimmed;
        }

        $matches = [];
        if (preg_match('/<script\b[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $script, $matches) !== 1) {
            return null;
        }

        // HTML does not decode character references inside a script element.
        $json = trim($matches[1]);

        return $json === '' ? null : $json;
    }
}
