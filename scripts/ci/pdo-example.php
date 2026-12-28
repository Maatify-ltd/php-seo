<?php

declare(strict_types=1);

/*
 * Runs examples/pdo-persistence-wiring.php on a real database with the shipped schema, and removes the table after it.
 * mysql-persistence-integration.sh calls it.
 */

$root = dirname(__DIR__, 2);
$pdo = new PDO((string) getenv('MAATIFY_SEO_TEST_DB_DSN'), (string) getenv('MAATIFY_SEO_TEST_DB_USER'), (string) getenv('MAATIFY_SEO_TEST_DB_PASSWORD'));
$pdo->exec('DROP TABLE IF EXISTS maa_seo_redirects');

try {
    $pdo->exec((string) file_get_contents($root . '/schema/maa_seo_redirects.sql'));
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/examples/pdo-persistence-wiring.php') . ' 2>&1', $output, $status);
    $text = implode("\n", $output);
    $redirect = json_decode($text, true);
    // Without a database, the example prints that it was skipped.
    if ($status !== 0 || !is_array($redirect) || ($redirect['target_entity_id'] ?? null) !== 'demo-42') {
        throw new RuntimeException("The PDO example failed with exit code {$status}:\n{$text}");
    }
    $rows = $pdo->query('SELECT COUNT(*) FROM maa_seo_redirects');
    if ($rows === false || (int) $rows->fetchColumn() !== 0) {
        throw new RuntimeException('The PDO example left a row in the table.');
    }
} finally {
    $pdo->exec('DROP TABLE IF EXISTS maa_seo_redirects');
}

echo "The PDO example passed on a real database.\n";
