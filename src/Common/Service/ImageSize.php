<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal Checks the width or height of a sharing image or video. */
final class ImageSize
{
    public static function requirePositive(?int $pixels, string $field): void
    {
        if ($pixels !== null && $pixels < 1) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected a number of pixels from 1 up, [{$pixels}] given.");
        }
    }
}
