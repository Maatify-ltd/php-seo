<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/** @internal Search engines cannot read a schema without `@context`, so a schema without it gets the usual one. */
final class SchemaContext
{
    /**
     * Puts `https://schema.org` as `@context` first. A schema that has the key stays as given.
     *
     * @param array<string, mixed> $schema
     * @return array<string, mixed>
     */
    public static function add(array $schema): array
    {
        return array_key_exists('@context', $schema) ? $schema : ['@context' => 'https://schema.org'] + $schema;
    }
}
