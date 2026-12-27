<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/** @internal */
final class ListKeys
{
    /**
     * Removes the gaps from the keys of a list, for example after array_filter(). A gap would turn it into a JSON object.
     *
     * An array with a string key is not a list, so it stays as given.
     *
     * @template T
     * @param array<array-key, T> $value
     * @return array<array-key, T>
     */
    public static function reindex(array $value): array
    {
        return array_filter(array_keys($value), is_string(...)) === [] ? array_values($value) : $value;
    }
}
