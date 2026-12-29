<?php

declare(strict_types=1);

/*
 * The guides show the output of the examples, and the capability map names every example.
 */

function examplesInGuidesAssert(string $label, bool $condition): void
{
    if (!$condition) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

$root = dirname(__DIR__);

// How many HTML and XML blocks of the guide are output of the example.
$shown = [
    ['advanced-product-structured-data', 'product-data', 5],
    ['basic-head-render', 'page-head', 1],
    ['fluent-builder', 'page-head', 1],
    ['hreflang-generation', 'canonical-and-hreflang', 1],
    ['jsonld-builders', 'json-ld', 1],
    ['meta-robots-canonical', 'canonical-and-hreflang', 1],
    ['meta-robots-canonical', 'robots', 1],
    ['schema-output', 'json-ld', 1],
    ['sitemap-output', 'sitemaps', 4],
];
foreach ($shown as [$example, $guide, $expected]) {
    $lines = [];
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("{$root}/examples/{$example}.php") . ' 2>&1', $lines, $status);
    examplesInGuidesAssert("{$example} runs", $status === 0);
    $output = implode("\n", $lines) . "\n";
    preg_match_all('/^```(?:html|xml)\n(.*?)^```$/ms', (string) file_get_contents("{$root}/docs/guides/usage/{$guide}.md"), $blocks);
    $found = count(array_filter($blocks[1], static fn(string $block): bool => str_contains($output, $block)));
    examplesInGuidesAssert("{$guide}.md shows {$expected} outputs of {$example}, not {$found}", $found === $expected);
}

// The first code of the page is the example, so a reader can copy either one.
$example = (string) file_get_contents($root . '/examples/fluent-builder.php');
$code = trim(str_replace('->render() . "\n";', '->render();', substr($example, (int) strpos($example, 'use Maatify'))));
examplesInGuidesAssert(
    'page-head.md shows the code of fluent-builder',
    str_contains((string) file_get_contents($root . '/docs/guides/usage/page-head.md'), "```php\n{$code}\n```"),
);

$map = (string) file_get_contents($root . '/docs/guides/USAGE_GUIDE.md');
$names = array_map(basename(...), glob($root . '/examples/*.php') ?: []);
examplesInGuidesAssert('there are examples', $names !== []);
// These two files only help the other examples.
foreach (array_diff($names, ['bootstrap.php', 'in-memory-repositories.php']) as $name) {
    examplesInGuidesAssert("the capability map names {$name}", str_contains($map, "../../examples/{$name})"));
}

echo "Examples in guides tests passed\n";
