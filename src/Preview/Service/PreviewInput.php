<?php

declare(strict_types=1);

namespace Maatify\Seo\Preview\Service;

use Maatify\Seo\Common\Service\BlankText;

/** @internal Reads the arrays that the preview factories accept. */
final class PreviewInput
{
    /**
     * Returns the value of the first key that holds a filled string. Without one, it returns an empty string when a key holds a blank string, and
     * null when no key holds a string.
     *
     * @param array<string, mixed> $input
     */
    public static function text(array $input, string ...$keys): ?string
    {
        $blank = null;
        foreach ($keys as $key) {
            $value = $input[$key] ?? null;
            if (is_string($value)) {
                if (!BlankText::isBlank($value)) {
                    return $value;
                }
                $blank = '';
            }
        }

        return $blank;
    }
}
