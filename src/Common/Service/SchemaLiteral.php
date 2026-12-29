<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal The text formats that Google expects for prices, currencies, and dates in structured data. */
final class SchemaLiteral
{
    /** Digits with an optional dot, without a sign, a currency, or a thousands separator. */
    public static function isPrice(string $value): bool
    {
        return preg_match('/\A\d+(?:\.\d+)?\z/', $value) === 1;
    }

    /**
     * Writes a price as text, because a calculated float such as 0.1 + 0.2 is not exactly 0.3 in PHP. A float keeps at most
     * six decimals, and a text stays as given.
     *
     * @throws SeoInvalidArgumentException when a float is INF or NAN
     */
    public static function priceText(int|float|string $price, string $field): string
    {
        if (!is_float($price)) {
            return (string) $price;
        }
        if (!is_finite($price)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected a price such as 19.99, but the value is INF or NAN.');
        }

        // A cast could write an exponent, such as 1.0E+15, and six decimals of a large float show digits that nobody wrote.
        for ($decimals = 0; $decimals < 6; $decimals++) {
            $text = number_format($price, $decimals, '.', '');
            if ((float) $text === $price) {
                return $text;
            }
        }

        return rtrim(rtrim(number_format($price, 6, '.', ''), '0'), '.');
    }

    /** Compares two values that isPrice() accepts, digit by digit. Returns a number below, equal to, or above 0. */
    public static function comparePrices(string $first, string $second): int
    {
        [$firstDigits, $firstDecimals] = explode('.', $first) + [1 => ''];
        [$secondDigits, $secondDecimals] = explode('.', $second) + [1 => ''];
        $width = max(strlen($firstDigits), strlen($secondDigits));

        return strcmp(
            str_pad($firstDigits, $width, '0', STR_PAD_LEFT) . '.' . rtrim($firstDecimals, '0'),
            str_pad($secondDigits, $width, '0', STR_PAD_LEFT) . '.' . rtrim($secondDecimals, '0'),
        );
    }

    /** The form of an ISO 4217 code. The code itself is not looked up. */
    public static function isCurrencyCode(string $value): bool
    {
        return preg_match('/\A[A-Z]{3}\z/', $value) === 1;
    }

    /**
     * Whether a text is an ISO 8601 date, with or without a time, in the extended or the basic form. A year alone, or a year
     * and month, is accepted too. The day must exist in the calendar.
     */
    public static function isDate(string $value): bool
    {
        if (preg_match('/\A(\d{4})(?:-?(\d{2})(?:-?(\d{2})(?:T(?:(?:[01]\d|2[0-3])(?::?[0-5]\d(?::?[0-6]\d(?:[.,]\d+)?)?)?|24(?::?00(?::?00(?:[.,]0+)?)?)?)(?:Z|[+-](?:0\d|1[0-4])(?::?[0-5]\d)?)?)?)?)?\z/', $value, $parts) !== 1) {
            return false;
        }

        return checkdate((int) ($parts[2] ?? 1), (int) ($parts[3] ?? 1), (int) $parts[1]);
    }
}
