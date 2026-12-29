<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal Checks a value against its column in schema/. */
final class FieldLength
{
    /**
     * Requires an ID from 1 to 4294967295, because the language columns are INT UNSIGNED.
     *
     * @throws SeoInvalidArgumentException when the value does not fit
     */
    public static function requireLanguageId(int $id, string $field): void
    {
        if ($id < 1) {
            throw SeoInvalidArgumentException::invalidId($field);
        }

        if ($id > 4_294_967_295) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected at most 4294967295, {$id} given.");
        }
    }

    /** The columns are utf8mb4. MySQL refuses other bytes, or cuts the text at them when strict mode is off. */
    private static function requireUtf8(?string $value, string $field): void
    {
        if ($value !== null && preg_match('//u', $value) !== 1) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected valid UTF-8 text.');
        }
    }

    /**
     * Requires valid UTF-8 text of at most $limit characters, as MySQL counts a VARCHAR column. Null passes.
     *
     * @throws SeoInvalidArgumentException when the value does not fit
     */
    public static function requireAtMost(?string $value, int $limit, string $field): void
    {
        if ($value === null) {
            return;
        }

        self::requireUtf8($value, $field);
        $length = CharacterCounter::count($value);
        if ($length > $limit) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected at most {$limit} characters, {$length} given.");
        }
    }

    /**
     * Requires valid UTF-8 text of at most 65535 bytes, as MySQL counts a TEXT column. Null passes.
     *
     * @throws SeoInvalidArgumentException when the value does not fit
     */
    public static function requireFitsText(?string $value, string $field): void
    {
        self::requireUtf8($value, $field);
        $bytes = strlen((string) $value);
        if ($bytes > 65535) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected at most 65535 bytes, {$bytes} given.");
        }
    }
}
