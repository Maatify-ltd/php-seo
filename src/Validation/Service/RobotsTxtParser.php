<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

/**
 * Splits a robots.txt file into its lines, for the validators.
 *
 * @internal
 */
final class RobotsTxtParser
{
    /** After this number of line problems, a validator stops at the next line and adds one diagnostic that says so. */
    public const MAX_LINE_DIAGNOSTICS = 1000;

    /**
     * Returns one record for each line that is not blank or a comment. The name is empty when the line has no colon.
     *
     * @return \Generator<int, array{name: string, value: string, line: int}>
     */
    public static function parse(string $content): \Generator
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }

        $lines = preg_split('/\r\n|\n|\r/', $content);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $lineIndex => $line) {
            $line = explode('#', $line, 2)[0];
            if (trim($line) === '') {
                continue;
            }

            $separator = strpos($line, ':');
            yield [
                'name' => $separator === false ? '' : strtolower(trim(substr($line, 0, $separator))),
                'value' => trim($separator === false ? $line : substr($line, $separator + 1), " \t"),
                'line' => $lineIndex + 1,
            ];
        }
    }
}
