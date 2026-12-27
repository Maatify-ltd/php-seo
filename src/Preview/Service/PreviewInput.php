<?php

declare(strict_types=1);

namespace Maatify\Seo\Preview\Service;

use Maatify\Seo\Common\Service\BlankText;

/** @internal Reads the arrays that the preview factories accept. */
final class PreviewInput
{
    /**
     * Returns the first of the keys that holds a text, or an empty string when every string is blank.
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
