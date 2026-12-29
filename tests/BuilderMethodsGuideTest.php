<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\AbstractJsonLdBuilder;

/* The guide of the builder methods lists every public method of every builder, and no other. */

$root = dirname(__DIR__);
$guide = (string) file_get_contents($root . '/docs/guides/usage/builder-methods.md');

preg_match_all('/^\| `(\w+Builder)` \| (.+) \|$/m', $guide, $rows, PREG_SET_ORDER);
$listed = [];
foreach ($rows as $row) {
    preg_match_all('/`(?:::)?(\w+)\(\)`/', $row[2], $names);
    $listed[$row[1]] = $names[1];
}

$common = array_map(static fn(ReflectionMethod $method): string => $method->name, (new ReflectionClass(AbstractJsonLdBuilder::class))->getMethods(ReflectionMethod::IS_PUBLIC));
$expected = [];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/src', FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if (!$file instanceof SplFileInfo || !str_ends_with($file->getFilename(), 'Builder.php')) {
        continue;
    }

    $class = 'Maatify\\Seo\\' . str_replace('/', '\\', substr($file->getPathname(), strlen($root . '/src/'), -4));
    if (!class_exists($class)) {
        continue;
    }

    $reflection = new ReflectionClass($class);
    if ($reflection->isAbstract() || str_contains((string) $reflection->getDocComment(), '@internal')) {
        continue;
    }

    $methods = [];
    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        $isCommon = $reflection->isSubclassOf(AbstractJsonLdBuilder::class) && in_array($method->name, $common, true);
        if (!$isCommon && !str_starts_with($method->name, '__') && !str_contains((string) $method->getDocComment(), '@internal')) {
            $methods[] = $method->name;
        }
    }
    $expected[$reflection->getShortName()] = $methods;
}

ksort($expected);
ksort($listed);
if (array_keys($expected) !== array_keys($listed)) {
    fwrite(STDERR, 'The builders of the guide differ: ' . implode(', ', [...array_diff(array_keys($expected), array_keys($listed)), ...array_diff(array_keys($listed), array_keys($expected))]) . "\n");
    exit(1);
}
foreach ($expected as $builder => $methods) {
    $missing = array_diff($methods, $listed[$builder]);
    $extra = array_diff($listed[$builder], $methods);
    if ($missing !== [] || $extra !== []) {
        fwrite(STDERR, "{$builder}: missing [" . implode(', ', $missing) . '], unknown [' . implode(', ', $extra) . "] in docs/guides/usage/builder-methods.md\n");
        exit(1);
    }
}

echo "OK\n";
