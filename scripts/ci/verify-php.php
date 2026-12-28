<?php

declare(strict_types=1);

/*
 * Prints the PHP version that really runs, and fails when it is not a stable patch of the expected minor version.
 * Usage: php verify-php.php 8.2
 */

$expected = $argv[1] ?? '';
if (preg_match('~^\d+\.\d+$~D', $expected) !== 1) {
    fwrite(STDERR, "Usage: php verify-php.php MINOR, for example 8.2\n");
    exit(1);
}

$passed = preg_match('~^' . preg_quote($expected, '~') . '\.\d+$~D', PHP_VERSION) === 1;
echo 'PHP ', PHP_VERSION, ' at ', PHP_BINARY, ', expected a stable ', $expected, '.x: ', $passed ? 'PASS' : 'FAIL', "\n";
exit($passed ? 0 : 1);
