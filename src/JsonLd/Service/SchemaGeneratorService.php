<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Service;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Turns a schema object into a JsonLdSchemaDTO, or joins several schemas in one `@graph`. */
final readonly class SchemaGeneratorService
{
    /**
     * Copies the data of a schema object, such as a JSON-LD builder, into a DTO.
     *
     * @throws SeoInvalidArgumentException When the object has no data, or its data is not an array.
     * @throws JsonLdBuildException When a builder contains itself or has more than 512 levels.
     */
    public function generate(\JsonSerializable $schema): JsonLdSchemaDTO
    {
        $serialized = $schema->jsonSerialize();
        if (!is_array($serialized) || $serialized === []) {
            throw SeoInvalidArgumentException::emptyField('schema');
        }

        /** @var array<string, mixed> $jsonLd */
        $jsonLd = $serialized;

        return new JsonLdSchemaDTO($jsonLd);
    }

    /**
     * Joins the schemas in the `@graph` of one schema.
     *
     * A node keeps its own `@context`, for example custom prefixes, unless it is the plain Schema.org one of the graph.
     *
     * @param list<\JsonSerializable> $schemas
     * @throws SeoInvalidArgumentException When the list is empty, an entry is not JsonSerializable, or a schema has no data.
     * @throws JsonLdBuildException When a builder contains itself or has more than 512 levels.
     */
    public function generateGraph(array $schemas): JsonLdSchemaDTO
    {
        if ($schemas === []) {
            throw SeoInvalidArgumentException::emptyField('schemas');
        }

        ListItems::requireInstances($schemas, \JsonSerializable::class, 'schemas');

        $graph = [];
        foreach ($schemas as $schema) {
            $serialized = $this->generate($schema)->jsonSerialize();
            if (self::isSchemaOrgContext($serialized['@context'] ?? null)) {
                unset($serialized['@context']);
            }
            $graph[] = $serialized;
        }

        return new JsonLdSchemaDTO([
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ]);
    }

    private static function isSchemaOrgContext(mixed $context): bool
    {
        return is_string($context) && preg_match('#\Ahttps?://schema\.org/?\z#i', $context) === 1;
    }
}
