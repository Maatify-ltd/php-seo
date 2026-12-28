<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Mapper;

use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Renders builders, schema DTOs, or arrays as JSON-LD `<script>` tags that are safe inside HTML. */
final readonly class JsonLdScriptRenderer
{
    /**
     * @param mixed $schemas a builder, a schema DTO, a schema array, or a list of them
     * @throws JsonLdBuildException when a schema holds a value that JSON cannot represent, such as text that is not valid UTF-8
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
     * @return list<array<string, mixed>>
     */
    private function normalizeSchemas(mixed $schemas): array
    {
        if ($schemas === null) {
            return [];
        }

        if ($schemas instanceof \JsonSerializable) {
            $serialized = $schemas->jsonSerialize();
            if (is_array($serialized)) {
                /** @var array<string, mixed> $serialized */
                return [$serialized];
            }
            return [];
        }

        if ($schemas instanceof JsonLdBuilderInterface) {
            return [$schemas->toArray()];
        }

        if (!is_array($schemas) || $schemas === []) {
            return [];
        }

        $schemas = ListKeys::reindex($schemas);
        if (!$this->isList($schemas)) {
            /** @var array<string, mixed> $schemas */
            return [$schemas];
        }

        $normalized = [];
        foreach ($schemas as $schema) {
            if ($schema instanceof \JsonSerializable) {
                $schema = $schema->jsonSerialize();
            } elseif ($schema instanceof JsonLdBuilderInterface) {
                $schema = $schema->toArray();
            }

            if (is_array($schema)) {
                /** @var array<string, mixed> $schema */
                $normalized[] = $schema;
            }
        }

        return $normalized;
    }

    /** @param array<mixed> $value */
    private function isList(array $value): bool
    {
        return array_is_list($value);
    }
}
