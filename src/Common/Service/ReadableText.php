<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

/** @internal */
final class ReadableText
{
    /** Returns a value for a message. A value that is not UTF-8 is percent-encoded, because it would break a JSON report. */
    public static function from(string $value): string
    {
        return preg_match('//u', $value) === 1
            ? $value
            : (string) preg_replace_callback('/[^\x20-\x7E]+/', static fn(array $match): string => rawurlencode($match[0]), $value);
    }
}
