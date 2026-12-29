<?php

declare(strict_types=1);

/*
 * Runs examples/pdo-persistence-wiring.php on a real database with the shipped schema, and removes the tables after it.
 * mysql-persistence-integration.sh calls it.
 */

$root = dirname(__DIR__, 2);
$pdo = new PDO((string) getenv('MAATIFY_SEO_TEST_DB_DSN'), (string) getenv('MAATIFY_SEO_TEST_DB_USER'), (string) getenv('MAATIFY_SEO_TEST_DB_PASSWORD'));
$tables = ['maa_seo_overrides', 'maa_seo_redirects'];
$pdo->exec('DROP TABLE IF EXISTS ' . implode(', ', $tables));

try {
    foreach ($tables as $table) {
        $pdo->exec((string) file_get_contents("{$root}/schema/{$table}.sql"));
    }
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/examples/pdo-persistence-wiring.php') . ' 2>&1', $output, $status);
    $text = implode("\n", $output);
    // Without a database, the example prints that it was skipped.
    foreach (['<title>The Title of Your Team</title>', '301 to https://example.com/article/demo-', ' goes to article demo-'] as $expected) {
        if ($status !== 0 || !str_contains($text, $expected)) {
            throw new RuntimeException("The PDO example failed with exit code {$status}, or did not print [{$expected}]:\n{$text}");
        }
    }
    // The redirect leads to the canonical URL of the page.
    if (preg_match('~<link rel="canonical" href="([^"]+)">~', $text, $canonical) !== 1 || !str_contains($text, "301 to {$canonical[1]}\n")) {
        throw new RuntimeException("The PDO example redirects to another URL than the canonical one:\n{$text}");
    }
    foreach ($tables as $table) {
        $rows = $pdo->query("SELECT COUNT(*) FROM {$table}");
        if ($rows === false || (int) $rows->fetchColumn() !== 0) {
            throw new RuntimeException("The PDO example left a row in {$table}.");
        }
    }
} finally {
    $pdo->exec('DROP TABLE IF EXISTS ' . implode(', ', $tables));
}

echo "The PDO example passed on a real database.\n";
