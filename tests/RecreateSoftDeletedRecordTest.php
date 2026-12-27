<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;

/*
 * create() takes the row of a soft-deleted record. SQLite stands in for MySQL, which the integration test covers.
 */

if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    echo "Recreate soft-deleted record tests skipped: no SQLite driver\n";
    exit(0);
}

function recreateSoftDeletedAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

/** SQLite has no FOR UPDATE. The statement before that query can stand for another connection. */
final class RecreateSoftDeletedPdo extends PDO
{
    public ?string $beforeLock = null;

    /** @param array<int, mixed> $options */
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if (str_ends_with($query, ' FOR UPDATE')) {
            $query = substr($query, 0, -strlen(' FOR UPDATE'));
            if ($this->beforeLock !== null) {
                $this->exec($this->beforeLock);
                $this->beforeLock = null;
            }
        }

        return parent::prepare($query, $options);
    }
}

$pdo = new RecreateSoftDeletedPdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE maa_seo_redirects (id INTEGER PRIMARY KEY AUTOINCREMENT, entity_type TEXT, language_id INTEGER, requested_slug TEXT, target_entity_type TEXT, target_entity_id TEXT, http_status INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT, UNIQUE (entity_type, language_id, requested_slug))');
$pdo->exec('CREATE TABLE maa_seo_overrides (id INTEGER PRIMARY KEY AUTOINCREMENT, entity_type TEXT, entity_id TEXT, language_id INTEGER, meta_title TEXT, meta_description TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT, UNIQUE (entity_type, entity_id, language_id))');

$redirects = new PdoRedirectRepository($pdo);
$overrides = new PdoSeoOverrideRepository($pdo);
/** @var array<string, array{callable(string): int, callable(int): bool, callable(int, string): bool, callable(): ?string}> $records create, delete, update, read */
$records = [
    'maa_seo_redirects' => [
        static fn(string $value): int => $redirects->create(new CreateRedirectCommand('page', 1, '/old', 'page', $value)),
        $redirects->softDelete(...),
        static fn(int $id, string $value): bool => $redirects->update(new UpdateRedirectCommand($id, 'page', $value, 301)),
        static fn(): ?string => $redirects->findActiveByRequestedSlug('page', 1, '/old')?->targetEntityId,
    ],
    'maa_seo_overrides' => [
        static fn(string $value): int => $overrides->create(new CreateSeoOverrideCommand('page', '1', 1, $value, null)),
        $overrides->softDelete(...),
        static fn(int $id, string $value): bool => $overrides->update(new UpdateSeoOverrideCommand($id, $value, null)),
        static fn(): ?string => $overrides->findActiveForEntity('page', '1', 1)?->metaTitle,
    ],
];
foreach ($records as $table => [$create, $delete, $update, $read]) {
    $id = $create('first');
    $delete($id);
    recreateSoftDeletedAssertSame("{$table}: update of a deleted record", false, $update($id, 'lost'));
    recreateSoftDeletedAssertSame("{$table}: the same row", $id, $create('second'));
    recreateSoftDeletedAssertSame("{$table}: the new value", 'second', $read());

    try {
        $create('third');
        recreateSoftDeletedAssertSame("{$table}: an active duplicate", 'an exception', 'no exception');
    } catch (SeoCodeAlreadyExistsException) {
    }
    recreateSoftDeletedAssertSame("{$table}: a rejected duplicate changes nothing", 'second', $read());

    // Another connection creates the record again while this one updates it.
    $delete($id);
    $pdo->beforeLock = "UPDATE {$table} SET deleted_at = NULL WHERE id = {$id}";
    recreateSoftDeletedAssertSame("{$table}: a concurrent update", [true, 'updated'], [$update($id, 'updated'), $read()]);
}

echo "Recreate soft-deleted record tests passed\n";
