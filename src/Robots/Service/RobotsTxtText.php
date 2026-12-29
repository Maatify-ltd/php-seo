<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal Checks the values that become one line of robots.txt. */
final class RobotsTxtText
{
    /**
     * Returns the value as given.
     *
     * @throws SeoInvalidArgumentException when it is not a string, or holds a control character, such as a line break
     */
    public static function requireLine(mixed $value, string $field): string
    {
        if (!is_string($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a string, ' . get_debug_type($value) . ' given.');
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Control characters are not allowed.');
        }

        return $value;
    }
}
