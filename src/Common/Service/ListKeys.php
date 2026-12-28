<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/**
 * Keeps a list a list in JSON, also when its keys have gaps.
 *
 * @internal
 */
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

    /**
     * Does the same for the arrays inside the value. An array with too many levels for JSON stays as given, because
     * json_encode() reports it.
     *
     * @param array<array-key, mixed> $value
     * @return array<array-key, mixed>
     */
    public static function reindexAll(array $value): array
    {
        return JsonDepth::isTooDeep($value) ? $value : self::reindexLevels($value);
    }

    /**
     * @param array<array-key, mixed> $value
     * @return array<array-key, mixed>
     */
    private static function reindexLevels(array $value): array
    {
        return array_map(static fn(mixed $item): mixed => is_array($item) ? self::reindexLevels($item) : $item, self::reindex($value));
    }
}
