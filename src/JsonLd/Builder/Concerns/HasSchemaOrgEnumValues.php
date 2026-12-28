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

    /**
     * Returns the Schema.org URL of one value, or of each value of a list.
     *
     * @param string|\BackedEnum|array<int, string|\BackedEnum> $value
     * @param class-string<\BackedEnum> $enum
     * @return string|list<string>
     * @throws SeoInvalidArgumentException When the list is empty, or the enum does not have a value.
     */
    private static function schemaOrgEnumValues(string|array|\BackedEnum $value, string $enum, string $property): string|array
    {
        if ($value === []) {
            throw SeoInvalidArgumentException::emptyField($property);
        }

        $url = static function (mixed $item) use ($enum, $property): string {
            if (!is_string($item) && !$item instanceof \BackedEnum) {
                throw SeoInvalidArgumentException::invalidValue($property, 'Expected strings and enum cases, ' . get_debug_type($item) . ' given.');
            }

            return self::schemaOrgEnumValue($item, $enum, $property);
        };

        return is_array($value) ? array_map($url, array_values($value)) : $url($value);
    }
}
