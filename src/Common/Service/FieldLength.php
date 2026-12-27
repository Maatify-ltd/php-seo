<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal Checks a text against the size of its column in schema/. */
final class FieldLength
{
    /** MySQL counts a VARCHAR column in characters. */
    public static function requireAtMost(?string $value, int $limit, string $field): void
    {
        if ($value === null) {
            return;
        }

        $length = CharacterCounter::count($value);
        if ($length > $limit) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected at most {$limit} characters, {$length} given.");
        }
    }

    /** MySQL counts a TEXT column in bytes. */
    public static function requireFitsText(?string $value, string $field): void
    {
        $bytes = strlen((string) $value);
        if ($bytes > 65535) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected at most 65535 bytes, {$bytes} given.");
        }
    }
}
