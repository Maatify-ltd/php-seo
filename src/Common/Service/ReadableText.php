<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/** @internal */
final class ReadableText
{
    /** Returns a value for a message, cut to $maxLength bytes. A value that is not UTF-8 is percent-encoded, because it would break a JSON report. */
    public static function from(string $value, int $maxLength = PHP_INT_MAX): string
    {
        $end = '';
        if (strlen($value) > $maxLength) {
            $end = '…';
            // Removes the bytes of a character that the cut leaves incomplete.
            $cut = substr($value, 0, $maxLength);
            $value = (preg_match('//u', $value) === 1 ? (string) preg_replace('/[\xC0-\xFF][\x80-\xBF]*\z/', '', $cut) : $cut);
        }

        return (preg_match('//u', $value) === 1
            ? $value
            : (string) preg_replace_callback('/[^\x20-\x7E]+/', static fn(array $match): string => rawurlencode($match[0]), $value)) . $end;
    }
}
