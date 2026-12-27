<?php

declare(strict_types=1);

/*
 * Each example must run from a clone and from the vendor directory of a project that installed the package.
 */

$root = dirname(__DIR__);
$project = sys_get_temp_dir() . '/maatify-seo-examples-' . bin2hex(random_bytes(6));
$installed = $project . '/vendor/maatify/php-seo/examples';
if (!mkdir($installed, 0o700, true)) {
    throw new RuntimeException('Unable to create the test project');
}

register_shutdown_function(static function () use ($project, $installed): void {
    array_map(unlink(...), glob($installed . '/*.php') ?: []);
    if (is_file($project . '/vendor/autoload.php')) {
        unlink($project . '/vendor/autoload.php');
    }
    foreach ([$installed, dirname($installed), dirname($installed, 2), $project . '/vendor', $project] as $directory) {
        rmdir($directory);
    }
});

file_put_contents($project . '/vendor/autoload.php', '<?php return require ' . var_export($root . '/vendor/autoload.php', true) . ';');
$examples = glob($root . '/examples/*.php') ?: [];
foreach ($examples as $example) {
    copy($example, $installed . '/' . basename($example));
}

$failures = [];
foreach ($examples as $example) {
    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($installed . '/' . basename($example)) . ' 2>&1', $output, $status);
    if ($status !== 0) {
        $failures[] = basename($example) . ': ' . implode("\n", array_slice($output, 0, 3));
    }
}

if ($examples === [] || $failures !== []) {
    fwrite(STDERR, "Assertion failed: every example runs in a project\n" . implode("\n", $failures) . "\n");
    exit(1);
}

echo "Examples in a project tests passed\n";
