<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal Rejects an option name that a method does not read, so that a misspelled option is not ignored. */
final class OptionNames
{
    /**
     * @param array<array-key, mixed> $options
     * @param list<string> $known
     */
    public static function requireKnown(array $options, array $known): void
    {
        foreach (array_keys($options) as $name) {
            if (!in_array($name, $known, true)) {
                throw SeoInvalidArgumentException::invalidValue((string) $name, 'There is no such option. The options are ' . implode(', ', $known) . '.');
            }
        }
    }
}
