<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal Checks the width or height of a sharing image, video, or player. */
final class ImageSize
{
    /**
     * Requires a number of pixels from 1 up. Null passes, because it means that the size is not known.
     *
     * @throws SeoInvalidArgumentException when the number is below 1
     */
    public static function requirePositive(?int $pixels, string $field): void
    {
        if ($pixels !== null && $pixels < 1) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected a number of pixels from 1 up, [{$pixels}] given.");
        }
    }
}
