<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder\Concerns;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** Changes an enum case, a short name, or a URL to the Schema.org URL of the value. */
trait HasSchemaOrgEnumValues
{
    /**
     * Returns the Schema.org URL of a value that is given as an enum case, a short name, or a URL.
     *
     * @param class-string<\BackedEnum> $enum
     * @throws SeoInvalidArgumentException When the enum does not have the value.
     */
    private static function schemaOrgEnumValue(string|\BackedEnum $value, string $enum, string $property): string
    {
        $value = $value instanceof \BackedEnum ? (string) $value->value : $value;
        $name = preg_replace('#\Ahttps?://schema\.org/#i', '', $value);
        $names = [];

        foreach ($enum::cases() as $case) {
            $names[] = basename((string) $case->value);
            if (end($names) === $name) {
                return (string) $case->value;
            }
        }

        throw SeoInvalidArgumentException::invalidValue($property, "[{$value}] is not one of " . implode(', ', $names) . '.');
    }
}
