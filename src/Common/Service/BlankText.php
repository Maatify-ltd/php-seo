<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/**
 * Finds blank texts and trims URLs, also with Unicode spaces.
 *
 * @internal
 */
final class BlankText
{
    /** Whether a text is empty or holds only spaces. trim() alone keeps a Unicode space, such as a non-breaking space. */
    public static function isBlank(string $text): bool
    {
        return trim($text) === '' || preg_match('~\A[\s\x{85}\p{Z}]+\z~u', $text) === 1;
    }

    /**
     * Removes the same spaces, and the invisible zero width space, word joiner, and byte order mark, from both ends of
     * a URL. A text that is not UTF-8 gets the result of trim().
     */
    public static function trimUrl(string $url): string
    {
        return preg_replace('~\A[\s\x{85}\p{Z}\x{200B}\x{2060}\x{FEFF}]+|[\s\x{85}\p{Z}\x{200B}\x{2060}\x{FEFF}]+\z~u', '', trim($url)) ?? trim($url);
    }
}
