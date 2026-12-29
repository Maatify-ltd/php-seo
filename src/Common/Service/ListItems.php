<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * Checks the items of a list that a caller passes, because PHP does not.
 *
 * @internal
 */
final class ListItems
{
    /**
     * @param array<array-key, mixed> $items
     * @param class-string $class
     * @throws SeoInvalidArgumentException when an item is not an instance of the class
     */
    public static function requireInstances(array $items, string $class, string $field): void
    {
        foreach ($items as $index => $item) {
            if (!$item instanceof $class) {
                throw SeoInvalidArgumentException::invalidValue($field . '.' . $index, 'Expected ' . substr((string) strrchr('\\' . $class, '\\'), 1) . '.');
            }
        }
    }

    /**
     * @param array<array-key, mixed> $items
     * @throws SeoInvalidArgumentException when an item is not a text
     */
    public static function requireStrings(array $items, string $field): void
    {
        foreach ($items as $index => $item) {
            if (!is_string($item)) {
                throw SeoInvalidArgumentException::invalidValue($field . '.' . $index, 'Expected a text.');
            }
        }
    }
}
