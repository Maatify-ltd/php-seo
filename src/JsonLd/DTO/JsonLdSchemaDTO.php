<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

/** A finished schema as an array. It does not check the content. */
final readonly class JsonLdSchemaDTO implements \JsonSerializable
{
    /**
     * @param array<string, mixed> $schema
     */
    public function __construct(
        private array $schema,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->schema;
    }
}
