<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Composer\Semver\Semver;

/* The PHP versions that composer.json accepts, by the rules of Composer. No other PHP version has to run. */

$manifest = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
$constraint = is_array($manifest) && is_array($manifest['require'] ?? null) ? $manifest['require']['php'] ?? null : null;
if (!is_string($constraint)) {
    fwrite(STDERR, "composer.json has no PHP version.\n");
    exit(1);
}

$versions = ['7.4.33' => false, '8.1.0' => false, '8.1.99' => false, '8.2.0' => false, '8.3.99' => false, '8.4.0' => true, '8.5.0' => true, '8.6.0' => true, '8.6.1' => true, '8.99.0' => true, '9.0.0' => false];
foreach ($versions as $version => $accepted) {
    if (Semver::satisfies($version, $constraint) !== $accepted) {
        fwrite(STDERR, "Assertion failed: [{$constraint}] must " . ($accepted ? 'accept' : 'refuse') . " PHP {$version}.\n");
        exit(1);
    }
}

echo "PHP constraint tests passed\n";
