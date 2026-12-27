<?php

declare(strict_types=1);

/*
 * The steps of the service setup guide run in order. SQLite stands in for the connection step.
 */

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    echo "Service setup guide tests skipped: no SQLite driver\n";
    exit(0);
}

$guide = file_get_contents(__DIR__ . '/../docs/guides/usage/service-setup.md');
preg_match_all('/^```php\n(.*?)^```/ms', $guide === false ? '' : $guide, $matches);
[$connection, $generator, $services, $page, $save, $send] = array_pad($matches[1], 6, '');

/** @return list<string> the lines that the steps print */
function serviceSetupGuideRun(string ...$steps): array
{
    $file = tempnam(sys_get_temp_dir(), 'maatify-seo-guide-');
    if ($file === false) {
        throw new RuntimeException('Unable to create the guide script');
    }

    $setup = <<<'PHP'
        register_shutdown_function(static function (): void { echo "\nstatus ", var_export(http_response_code(), true); });
        $pdo = new PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE maa_seo_redirects (id INTEGER PRIMARY KEY, entity_type TEXT, language_id INTEGER, requested_slug TEXT, target_entity_type TEXT, target_entity_id TEXT, http_status INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT)');
        $pdo->exec('CREATE TABLE maa_seo_overrides (id INTEGER PRIMARY KEY, entity_type TEXT, entity_id TEXT, language_id INTEGER, meta_title TEXT, meta_description TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT)');
        PHP;
    $script = "<?php\nrequire " . var_export(dirname(__DIR__) . '/vendor/autoload.php', true) . ";\n" . $setup . "\n" . implode("\n", $steps) . "\n";
    file_put_contents($file, $script);
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file) . ' 2>&1', $output);
    unlink($file);

    return $output;
}

function serviceSetupGuideAssert(string $label, bool $passed, mixed $actual): void
{
    if (!$passed) {
        fwrite(STDERR, "Assertion failed: {$label}\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

serviceSetupGuideAssert('the guide keeps its six PHP steps', count($matches[1]) === 6 && str_contains($connection, 'new PDO('), count($matches[1]));

$head = serviceSetupGuideRun($generator, $services, $page);
serviceSetupGuideAssert('the page step prints the head', ($head[0] ?? '') === '<title>Running Shoes</title>', $head);
serviceSetupGuideAssert('the URL generator fills the canonical', in_array('<link rel="canonical" href="https://example.com/product/42-running-shoes">', $head, true), $head);

foreach (['og:type" content="product', 'og:image" content="https://example.com/shoes.jpg', 'twitter:card" content="summary_large_image'] as $tag) {
    serviceSetupGuideAssert('the page can be shared: ' . $tag, str_contains(implode("\n", $head), $tag), $head);
}

$redirect = serviceSetupGuideRun($generator, $services, $save, $send);
serviceSetupGuideAssert('the redirect step sends the saved status', end($redirect) === 'status 301', $redirect);

$missing = serviceSetupGuideRun($generator, $services, $send);
serviceSetupGuideAssert('a request without a redirect is a 404', end($missing) === 'status 404', $missing);

$gone = serviceSetupGuideRun($generator, $services, "\$redirectManager->recordGoneRedirect('product', 1, 'old-shoes');", $send);
serviceSetupGuideAssert('a page that is gone is a 410', end($gone) === 'status 410', $gone);

echo "Service setup guide tests passed\n";
