<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Common\Service\StoredValue;
use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoPersistenceException;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;

/*
 * A row with a wrong value, a missing ID, and a database error reach the caller. SQLite stands in for MySQL.
 */

function storedValueAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

/** @param callable(): mixed $callback */
function storedValueError(callable $callback): string
{
    try {
        $callback();
    } catch (SeoPersistenceException $exception) {
        storedValueAssertSame('the code and status', [SeoErrorCode::INVALID_STORED_VALUE, 500, false], [$exception->getCode(), $exception->getHttpStatus(), $exception->isSafe()]);

        return $exception->getMessage();
    } catch (PDOException) {
        return 'PDOException';
    }

    return 'no exception';
}

/** The ID that the driver reports can be replaced. */
final class StoredValuePdo extends PDO
{
    public ?string $reportedId = null;

    public function lastInsertId(?string $name = null): string|false
    {
        return $this->reportedId ?? parent::lastInsertId($name);
    }
}

$pdo = new StoredValuePdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE maa_seo_redirects (id INTEGER PRIMARY KEY, entity_type, language_id, requested_slug, target_entity_type, target_entity_id, http_status, created_at DEFAULT CURRENT_TIMESTAMP, deleted_at, UNIQUE (entity_type, language_id, requested_slug), CHECK (requested_slug <> \'/refused\'))');
$pdo->exec('CREATE TABLE maa_seo_overrides (id INTEGER PRIMARY KEY, entity_type, entity_id, language_id, meta_title, meta_description, created_at DEFAULT CURRENT_TIMESTAMP, updated_at DEFAULT CURRENT_TIMESTAMP, deleted_at, CHECK (entity_id <> \'refused\'))');
$redirects = new PdoRedirectRepository($pdo);
$overrides = new PdoSeoOverrideRepository($pdo);

$redirectId = $redirects->create(new CreateRedirectCommand('page', 1, '/old', 'page', '7'));
$overrideId = $overrides->create(new CreateSeoOverrideCommand('page', '7', 1, null, null));
storedValueAssertSame('a correct redirect', '7', $redirects->findById($redirectId)?->targetEntityId);
storedValueAssertSame('a stored NULL stays null', null, $overrides->findById($overrideId)?->metaTitle);

foreach ([
    ['maa_seo_redirects', 'entity_type', 'NULL'],
    ['maa_seo_redirects', 'language_id', 'NULL'],
    ['maa_seo_redirects', 'language_id', "'1x'"],
    ['maa_seo_redirects', 'language_id', '0'],
    ['maa_seo_redirects', 'language_id', '4294967296'],
    ['maa_seo_redirects', 'requested_slug', 'NULL'],
    ['maa_seo_redirects', 'target_entity_id', '1.5'],
    ['maa_seo_redirects', 'http_status', 'NULL'],
    ['maa_seo_redirects', 'http_status', '200'],
    ['maa_seo_redirects', 'created_at', 'NULL'],
    ['maa_seo_overrides', 'entity_type', 'NULL'],
    ['maa_seo_overrides', 'language_id', "'1x'"],
    ['maa_seo_overrides', 'meta_title', '1.5'],
    ['maa_seo_overrides', 'created_at', 'NULL'],
    ['maa_seo_overrides', 'entity_id', 'NULL'],
    ['maa_seo_overrides', 'updated_at', 'NULL'],
] as [$table, $column, $value]) {
    $pdo->beginTransaction();
    $pdo->exec("UPDATE {$table} SET {$column} = {$value}");
    $find = $table === 'maa_seo_redirects' ? static fn(): mixed => $redirects->findById($redirectId) : static fn(): mixed => $overrides->findById($overrideId);
    storedValueAssertSame("{$column} = {$value}", "The column [{$column}] of row [1] of [{$table}] is missing or holds a wrong value.", storedValueError($find));
    $pdo->rollBack();
}

foreach (['0', '', '-1', 'abc', '01', '4294967296', '99999999999999999999'] as $index => $id) {
    $pdo->reportedId = $id;
    storedValueAssertSame("the inserted ID [{$id}]", 'The database returned no valid ID for the new row of [maa_seo_redirects].', storedValueError(static fn(): int => $redirects->create(new CreateRedirectCommand('page', 1, '/id-' . $index, 'page', '7'))));
    storedValueAssertSame("the inserted ID [{$id}] of an override", 'The database returned no valid ID for the new row of [maa_seo_overrides].', storedValueError(static fn(): int => $overrides->create(new CreateSeoOverrideCommand('page', 'id-' . $index, 1, null, null))));
}
$pdo->reportedId = null;

// Another broken constraint is no duplicate, although its SQLSTATE is 23000 too.
storedValueAssertSame('a refused redirect', 'PDOException', storedValueError(static fn(): int => $redirects->create(new CreateRedirectCommand('page', 1, '/refused', 'page', '7'))));
storedValueAssertSame('a refused override', 'PDOException', storedValueError(static fn(): int => $overrides->create(new CreateSeoOverrideCommand('page', 'refused', 1, null, null))));

// The server names the key at the end of its message.
foreach (["Duplicate entry '5' for key 'maa_seo_redirects.PRIMARY'" => false, "Duplicate entry '5' for key 'PRIMARY'" => false, "Duplicate entry 'PRIMARY' for key 'uq_maa_seo_redirects'" => true] as $message => $isDuplicate) {
    $error = new PDOException($message);
    $error->errorInfo = ['23000', 1062, $message];
    storedValueAssertSame($message, $isDuplicate, StoredValue::isDuplicateRecord($error));
}

// The import reports a wrong row, and lets a database error through.
$importer = new SeoMetadataImporter($overrides, $redirects);
$row = ['entity_type' => 'page', 'language_id' => 1, 'requested_slug' => '/a', 'target_entity_type' => 'page', 'target_entity_id' => '7', 'http_status' => 301];
$payload = static fn(string $slug, int $status): array => ['schema_version' => '2.0', 'data' => ['seo_overrides' => [], 'redirects' => [['requested_slug' => $slug, 'http_status' => $status] + $row, ['requested_slug' => $slug . '-next'] + $row]]];
$result = $importer->importArray($payload('/wrong', 308));
storedValueAssertSame('a wrong row is reported', [1, 1], [$result->failed, $result->created]);
storedValueAssertSame('a database error stops the import', 'PDOException', storedValueError(static fn(): mixed => $importer->importArray($payload('/refused', 301))));
$override = ['entity_type' => 'page', 'entity_id' => 'refused', 'language_id' => 1, 'meta_title' => null, 'meta_description' => null];
storedValueAssertSame('a database error of an override stops the import', 'PDOException', storedValueError(static fn(): mixed => $importer->importArray(['schema_version' => '2.0', 'data' => ['seo_overrides' => [$override], 'redirects' => []]])));
storedValueAssertSame('no row after the error', null, $redirects->findActiveByRequestedSlug('page', 1, '/refused-next'));

echo "Stored value tests passed\n";
