<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/**
 * Checks the numbers that identify a product in every shop.
 *
 * @internal
 */
final class ProductCode
{
    /** A GTIN has 8, 12, 13, or 14 digits, and the last one is calculated from the others. */
    public static function isGtin(string $value): bool
    {
        if (preg_match('/\A(?:\d{8}|\d{12,14})\z/', $value) !== 1) {
            return false;
        }

        $sum = 0;
        foreach (array_reverse(str_split($value)) as $position => $digit) {
            $sum += (int) $digit * ($position % 2 === 0 ? 1 : 3);
        }

        return $sum % 10 === 0;
    }

    /** An ISBN of 13 digits is a GTIN that starts with 978 or 979. */
    public static function isIsbn13(string $value): bool
    {
        return preg_match('/\A97[89]\d{10}\z/', $value) === 1 && self::isGtin($value);
    }
}
