<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

/** The base of the JSON-LD builders. Extend it to build a type that the package does not have. */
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
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
