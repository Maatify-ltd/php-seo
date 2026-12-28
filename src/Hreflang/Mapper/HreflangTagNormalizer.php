<?php

declare(strict_types=1);

namespace Maatify\Seo\Hreflang\Mapper;

/** @internal */
final class HreflangTagNormalizer
{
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

        // A tag with other parts, such as a variant.
        [$language, $rest] = explode('-', $value, 2) + [1 => ''];

        return strtolower($language) . ($rest === '' ? '' : '-' . strtoupper($rest));
    }

    public static function isValidSyntax(?string $value): bool
    {
        if ($value === null) {
            return false;
        }

        return preg_match('/\Ax-default\z/i', $value) === 1
            || preg_match('/\A[A-Za-z]{2,3}(?:-[A-Za-z]{4}(?:-[A-Za-z]{2}|-[0-9]{3})?|-([A-Za-z]{2}|[0-9]{3}))?\z/', $value) === 1;
    }

    public static function isStrictDomainCompatible(string $value): bool
    {
        $value = strtolower(trim($value));

        return $value === 'x-default' || preg_match('/\A[a-z]{2,3}(?:-[a-z0-9]{2,8})*\z/', $value) === 1;
    }
}
