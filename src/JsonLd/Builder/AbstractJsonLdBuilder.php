<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/**
 * The base of the JSON-LD builders. Extend it to build a type that the package does not have.
 * A setter that adds a default type throws JsonLdBuildException when a `@list` or `@set` value contains itself or has more than 512 levels.
 */
abstract class AbstractJsonLdBuilder implements JsonLdBuilderInterface, \JsonSerializable
{
    use JsonLdBuilderTrait;

    /**
     * Stores the first properties as given. Pass `@context` and `@type` here, because the base adds none.
     *
     * @param array<string, mixed> $schema
     */
    public function __construct(array $schema = [])
    {
        $this->schema = $schema;
    }

    /**
     * Returns the same array as toArray(), so that a builder can be passed wherever a serializable schema is accepted.
     *
     * @return array<string, mixed>
     * @throws JsonLdBuildException When a builder contains itself or has more than 512 levels.
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
