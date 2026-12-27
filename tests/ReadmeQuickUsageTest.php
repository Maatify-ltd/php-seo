<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

function readmeQuickUsageFail(string $message): never
{
    fwrite(STDERR, "Assertion failed: {$message}\n");
    exit(1);
}

$readme = file_get_contents(__DIR__ . '/../README.md');
if ($readme === false) {
    readmeQuickUsageFail('README.md is readable');
}

if (preg_match('/^## Quick Usage\n.*?^```php\n<\?php\n(.*?)^```\n.*?^```html\n(.*?)^```$/ms', $readme, $match) !== 1) {
    readmeQuickUsageFail('Quick Usage has a PHP example, then its HTML output');
}

$autoload = "require __DIR__ . '/vendor/autoload.php';\n";
if (substr_count($match[1], $autoload) !== 1) {
    readmeQuickUsageFail('the example loads the Composer autoloader');
}

// The autoloader is already loaded. Its path in the example is that of the consumer project.
ob_start();
eval(str_replace($autoload, '', $match[1]));
$output = ob_get_clean();

if ($output !== rtrim($match[2], "\n")) {
    readmeQuickUsageFail("the README shows the actual output of its example. Actual output:\n{$output}");
}

fwrite(STDOUT, "README Quick Usage test passed.\n");
