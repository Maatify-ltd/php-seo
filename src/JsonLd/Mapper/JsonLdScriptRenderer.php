<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Mapper;

use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Renders builders, schema DTOs, or arrays as JSON-LD `<script>` tags that are safe inside HTML. */
final readonly class JsonLdScriptRenderer
{
    /**
     * @param mixed $schemas a builder, a schema DTO, a schema array, or a list of them
     * @throws SeoInvalidArgumentException when a value is not a schema. Null and an empty array write nothing.
     * @throws JsonLdBuildException when a schema contains itself, has too many levels, or holds a value that JSON cannot represent, such as text that is not valid UTF-8
     */
    public function render(mixed $schemas): string
    {
        $normalizedSchemas = $this->normalizeSchemas($schemas);
        $scripts = [];

        foreach ($normalizedSchemas as $schema) {
            if ($schema === []) {
                continue;
            }

            try {
                $json = json_encode($schema, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            } catch (\JsonException $exception) {
                throw JsonLdBuildException::encodingFailed($exception);
            }

            $scripts[] = '<script type="application/ld+json">' . $json . '</script>';
        }

        return implode("\n", $scripts);
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private function normalizeSchemas(mixed $schemas): array
    {
        $isList = is_array($schemas) && array_is_list(ListKeys::reindex($schemas));
        $normalized = [];
        foreach ($isList ? $schemas : [$schemas] as $schema) {
            $value = match (true) {
                $schema instanceof \JsonSerializable => $schema->jsonSerialize(),
                $schema instanceof JsonLdBuilderInterface => $schema->toArray(),
                default => $schema,
            };
            if ($value === null) {
                continue;
            }
            if (!is_array($value)) {
                throw SeoInvalidArgumentException::invalidValue('schemas', 'Expected builders, schema DTOs, and arrays, ' . get_debug_type($schema) . ' given.');
            }

            $normalized[] = ListKeys::reindexAll($value);
        }

        return $normalized;
    }
}
