<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\Redirect\Service\RedirectQueryService;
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

/** Gives a broken unique key of SQLite the error code of MySQL. */
final class RecreateSoftDeletedStatement extends PDOStatement
{
    protected function __construct() {}

    /** @param ?array<array-key, mixed> $params */
    public function execute(?array $params = null): bool
    {
        try {
            return parent::execute($params);
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE constraint failed')) {
                $exception->errorInfo = ['23000', 1062, 'Duplicate entry'];
            }

            throw $exception;
        }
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

$pdo = new RecreateSoftDeletedPdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_STATEMENT_CLASS => [RecreateSoftDeletedStatement::class, []]]);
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
    $pdo->exec("UPDATE {$table} SET created_at = '2001-01-01 00:00:00' WHERE id = {$id}");
    recreateSoftDeletedAssertSame("{$table}: update of a deleted record", false, $update($id, 'lost'));
    recreateSoftDeletedAssertSame("{$table}: the same row", $id, $create('second'));
    recreateSoftDeletedAssertSame("{$table}: the new value", 'second', $read());
    /** @var PDOStatement $old */
    $old = $pdo->query("SELECT COUNT(*) FROM {$table} WHERE created_at < '2002-01-01'");
    recreateSoftDeletedAssertSame("{$table}: a new creation date", 0, (int) $old->fetchColumn());

    try {
        $create('third');
        recreateSoftDeletedAssertSame("{$table}: an active duplicate", 'an exception', 'no exception');
    } catch (SeoCodeAlreadyExistsException $exception) {
        recreateSoftDeletedAssertSame("{$table}: the cause of a duplicate", true, $exception->getPrevious() instanceof PDOException);
        recreateSoftDeletedAssertSame("{$table}: the status of a duplicate", 409, $exception->getHttpStatus());
    }
    recreateSoftDeletedAssertSame("{$table}: a rejected duplicate changes nothing", 'second', $read());

    // Another connection creates the record again while this one updates it.
    $delete($id);
    $pdo->beforeLock = "UPDATE {$table} SET deleted_at = NULL WHERE id = {$id}";
    recreateSoftDeletedAssertSame("{$table}: a concurrent update", [true, 'updated'], [$update($id, 'updated'), $read()]);
}

// A new record keeps its own spelling when the collation matches another one, as MySQL does by default.
$anyCase = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_STATEMENT_CLASS => [RecreateSoftDeletedStatement::class, []]]);
$anyCase->exec('CREATE TABLE maa_seo_redirects (id INTEGER PRIMARY KEY AUTOINCREMENT, entity_type TEXT COLLATE NOCASE, language_id INTEGER, requested_slug TEXT COLLATE NOCASE, target_entity_type TEXT, target_entity_id TEXT, http_status INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT, UNIQUE (entity_type, language_id, requested_slug))');
$anyCase->exec('CREATE TABLE maa_seo_overrides (id INTEGER PRIMARY KEY AUTOINCREMENT, entity_type TEXT COLLATE NOCASE, entity_id TEXT COLLATE NOCASE, language_id INTEGER, meta_title TEXT, meta_description TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT, UNIQUE (entity_type, entity_id, language_id))');
$redirects = new PdoRedirectRepository($anyCase);
$overrides = new PdoSeoOverrideRepository($anyCase);
$redirects->softDelete($redirects->create(new CreateRedirectCommand('Page', 1, '/Old', 'page', '1')));
$redirect = $redirects->findById($redirects->create(new CreateRedirectCommand('page', 1, " /old\n", 'page', '1')));
recreateSoftDeletedAssertSame('a redirect with another spelling, without spaces', ['page', '/old'], [$redirect?->entityType, $redirect?->requestedSlug]);
recreateSoftDeletedAssertSame('a redirect found by a slug with spaces', $redirect?->id, (new RedirectQueryService($redirects))->getActiveByRequestedSlug('page', 1, ' /old ')->id);
$overrides->softDelete($overrides->create(new CreateSeoOverrideCommand('Video', 'dQw4', 1, 'A', null)));
$override = $overrides->findById($overrides->create(new CreateSeoOverrideCommand('video', 'DQW4', 1, 'B', null)));
recreateSoftDeletedAssertSame('an override with another spelling', ['video', 'DQW4'], [$override?->entityType, $override?->entityId]);

echo "Recreate soft-deleted record tests passed\n";
