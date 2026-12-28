<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/** @internal The text formats that Google expects for prices, currencies, and dates in structured data. */
final class SchemaLiteral
{
    /** Digits with an optional dot, without a sign, a currency, or a thousands separator. */
    public static function isPrice(string $value): bool
    {
        return preg_match('/\A\d+(?:\.\d+)?\z/', $value) === 1;
    }

    /** The form of an ISO 4217 code. The code itself is not looked up. */
    public static function isCurrencyCode(string $value): bool
    {
        return preg_match('/\A[A-Z]{3}\z/', $value) === 1;
    }

    /** An ISO 8601 date or date with a time, in the extended or the basic form. */
    public static function isDate(string $value): bool
    {
        if (preg_match('/\A(\d{4})(?:-?(\d{2})(?:-?(\d{2})(?:T([01]\d|2[0-4])(?::?[0-5]\d(?::?[0-6]\d(?:[.,]\d+)?)?)?(?:Z|[+-](?:0\d|1[0-4])(?::?[0-5]\d)?)?)?)?)?\z/', $value, $parts) !== 1) {
            return false;
        }

        return checkdate((int) ($parts[2] ?? 1), (int) ($parts[3] ?? 1), (int) $parts[1]);
    }
}
