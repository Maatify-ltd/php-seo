<?php

declare(strict_types=1);

namespace Maatify\Seo\Hreflang\Mapper;

/**
 * Writes a language tag in its usual case, such as `ar-EG`, and checks its form. It does not check whether the language exists.
 *
 * @internal
 */
final class HreflangTagNormalizer
{
    /**
     * Writes a code in its usual form, such as `en-US` for `EN_us`. It does not check the code.
     * A text that is empty or holds only separators gives an empty string.
     */
    public static function normalize(string $value): string
    {
        // `zh_Hant` is the form of ICU and the PHP Locale class.
        $value = trim((string) preg_replace('/[-_]+/', '-', trim($value)), '-');
        if ($value === '') {
            return '';
        }

        if (strcasecmp($value, 'x-default') === 0) {
            return 'x-default';
        }

        if (preg_match('/\A([A-Za-z]{2,3})(?:-([A-Za-z]{4})(?:-([A-Za-z]{2}|[0-9]{3}))?|-([A-Za-z]{2}|[0-9]{3}))?\z/', $value, $matches) === 1) {
            $normalized = strtolower($matches[1]);
            $script = $matches[2] ?? '';
            $region = ($matches[3] ?? '') !== '' ? $matches[3] : ($matches[4] ?? '');

            if ($script !== '') {
                $normalized .= '-' . ucfirst(strtolower($script));
            }
            if ($region !== '') {
                $normalized .= '-' . (ctype_digit($region) ? $region : strtoupper($region));
            }

            return $normalized;
        }

        // A tag with other parts, such as the variant of `ca-ES-valencia`.
        $parts = explode('-', strtolower($value));
        foreach ($parts as $index => $part) {
            if ($index > 0 && strlen($part) === 2) {
                $parts[$index] = strtoupper($part);
            } elseif ($index > 0 && strlen($part) === 4) {
                // The script, also in `zh-cmn-Hans-CN`. A variant of four characters starts with a digit.
                $parts[$index] = ucfirst($part);
            }
        }

        return implode('-', $parts);
    }

    /**
     * Whether a value is `x-default`, or has only the language, extended language, script, region, and variant parts of RFC 5646, in this order.
     * An extension or a private part, such as `en-x-pirate`, is refused, as in the builder. Null is not valid.
     */
    public static function isValidSyntax(?string $value): bool
    {
        if ($value === null) {
            return false;
        }

        return preg_match('/\Ax-default\z/i', $value) === 1
            || preg_match('/\A[A-Za-z]{2,3}(?:-[A-Za-z]{3}){0,3}(?:-[A-Za-z]{4})?(?:-(?:[A-Za-z]{2}|[0-9]{3}))?(?:-(?:[A-Za-z0-9]{5,8}|[0-9][A-Za-z0-9]{3}))*\z/', $value) === 1;
    }

    /**
     * Whether the DTOs and builders accept a code: `x-default`, or a language of two or three letters with parts of two to eight letters or digits.
     * It does not check the order of the parts, as isValidSyntax() does.
     */
    public static function isStrictDomainCompatible(string $value): bool
    {
        $value = strtolower(self::normalize($value));

        return $value === 'x-default' || preg_match('/\A[a-z]{2,3}(?:-[a-z0-9]{2,8})*\z/', $value) === 1;
    }
}
