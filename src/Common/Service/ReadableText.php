<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/**
 * Makes a value of a caller safe to show in a message.
 *
 * @internal
 */
final class ReadableText
{
    /**
     * Returns a value for a message. A value longer than $maxLength bytes is cut there, or before a character that the cut
     * would split, and gets an ellipsis. In a value that is not UTF-8, the bytes that are not printable ASCII are
     * percent-encoded, because they would break a JSON report.
     */
    public static function from(string $value, int $maxLength = PHP_INT_MAX): string
    {
        $end = '';
        if (strlen($value) > $maxLength) {
            $end = '…';
            // Removes the bytes of a character that the cut leaves incomplete.
            $cut = substr($value, 0, $maxLength);
            $isCutInCharacter = preg_match('//u', $value) === 1 && preg_match('//u', $cut) !== 1;
            $value = $isCutInCharacter ? (string) preg_replace('/[\xC0-\xFF][\x80-\xBF]*\z/', '', $cut) : $cut;
        }

        return (preg_match('//u', $value) === 1
            ? $value
            : (string) preg_replace_callback('/[^\x20-\x7E]+/', static fn(array $match): string => rawurlencode($match[0]), $value)) . $end;
    }
}
