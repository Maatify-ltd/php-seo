<?php

declare(strict_types=1);

use Maatify\Seo\Common\DTO\PageDTO;
use Maatify\Seo\Common\Service\StoredValue;
use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Exception\SeoConfigurationException;
use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\Exception\SeoPersistenceException;
use Maatify\Seo\Factory\SeoBindings;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Management\Criteria\AdminRedirectListCriteria;
use Maatify\Seo\Redirect\Management\DTO\AdminRedirectDTO;
use Maatify\Seo\Redirect\Management\Repository\AdminRedirectListRepositoryInterface;
use Maatify\Seo\Redirect\Management\Repository\Pdo\PdoAdminRedirectListRepository;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectListService;
use Maatify\Seo\SeoOverride\Management\Criteria\AdminSeoOverrideListCriteria;
use Maatify\Seo\SeoOverride\Management\DTO\AdminSeoOverrideDTO;
use Maatify\Seo\SeoOverride\Management\Repository\Pdo\PdoAdminSeoOverrideListRepository;
use Maatify\Seo\SeoOverride\Management\Service\AdminSeoOverrideListService;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;
use Maatify\Seo\SeoOverride\Service\SeoOverrideCommandService;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;

require_once dirname(__DIR__) . '/bootstrap.php';

/** @return list<string> */
function mysqlPersistenceOwnedTables(): array
{
    return [
        'maa_seo_redirects',
        'maa_seo_overrides',
    ];
}

function mysqlPersistenceAssertSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf(
            '%s. Expected %s, got %s.',
            $message,
            var_export($expected, true),
            var_export($actual, true),
        ));
    }
}

function mysqlPersistenceAssertTrue(bool $actual, string $message): void
{
    mysqlPersistenceAssertSame(true, $actual, $message);
}

/**
 * @param class-string<Throwable> $expectedClass
 * @param \Closure(): mixed        $operation
 */
function mysqlPersistenceAssertThrows(string $expectedClass, \Closure $operation, string $message): void
{
    try {
        $operation();
    } catch (Throwable $exception) {
        if (! $exception instanceof $expectedClass) {
            throw new RuntimeException(sprintf(
                '%s. Expected %s, got %s.',
                $message,
                $expectedClass,
                $exception::class,
            ), 0, $exception);
        }

        return;
    }

    throw new RuntimeException(sprintf('%s. Expected %s, but nothing was thrown.', $message, $expectedClass));
}

function mysqlPersistenceRequiredEnvironmentValue(string $name): string
{
    $value = getenv($name);
    if (! is_string($value) || trim($value) === '') {
        throw new RuntimeException(sprintf(
            'Required MySQL Integration environment variable [%s] is missing or empty.',
            $name,
        ));
    }

    return $value;
}

function mysqlPersistenceValidateDsn(string $dsn): void
{
    if (! str_starts_with($dsn, 'mysql:')) {
        throw new RuntimeException('MySQL Integration requires a PDO MySQL DSN beginning with [mysql:].');
    }

    $dsnOptions = substr($dsn, strlen('mysql:'));
    $requiredOptions = ['host', 'port', 'dbname', 'charset'];
    foreach ($requiredOptions as $option) {
        if (! preg_match('/(?:^|;)' . preg_quote($option, '/') . '=([^;]+)(?:;|$)/', $dsnOptions, $matches)) {
            throw new RuntimeException(sprintf('MySQL Integration DSN must include a non-empty [%s] option.', $option));
        }

        $value = $matches[1];
        if ($option === 'host' && ! in_array($value, ['127.0.0.1', 'localhost'], true)) {
            throw new RuntimeException('MySQL Integration DSN host must be local (127.0.0.1 or localhost).');
        }

        if ($option === 'port' && (! ctype_digit($value) || (int) $value < 1 || (int) $value > 65535)) {
            throw new RuntimeException('MySQL Integration DSN port must be between 1 and 65535.');
        }

        if ($option === 'dbname' && ! preg_match('/^[A-Za-z0-9_]+_test$/', $value)) {
            throw new RuntimeException('MySQL Integration DSN database name must be a dedicated name ending in [_test].');
        }

        if ($option === 'charset' && $value !== 'utf8mb4') {
            throw new RuntimeException('MySQL Integration DSN charset must be [utf8mb4].');
        }
    }
}

function mysqlPersistenceDropOwnedTables(PDO $pdo): void
{
    foreach (array_reverse(mysqlPersistenceOwnedTables()) as $table) {
        $pdo->exec(sprintf('DROP TABLE IF EXISTS `%s`', $table));
    }
}

function mysqlPersistenceVerifySchemas(PDO $pdo): void
{
    foreach (mysqlPersistenceOwnedTables() as $table) {
        $statement = $pdo->prepare(
            'SELECT ENGINE, TABLE_COLLATION FROM information_schema.TABLES '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name',
        );
        $statement->execute(['table_name' => $table]);

        /** @var array<string, mixed>|false $tableMetadata */
        $tableMetadata = $statement->fetch(PDO::FETCH_ASSOC);
        if ($tableMetadata === false) {
            throw new RuntimeException(sprintf('Shipped schema did not create table [%s].', $table));
        }

        mysqlPersistenceAssertSame('InnoDB', $tableMetadata['ENGINE'] ?? null, sprintf('Table [%s] uses InnoDB.', $table));
        mysqlPersistenceAssertSame(
            'utf8mb4_unicode_ci',
            $tableMetadata['TABLE_COLLATION'] ?? null,
            sprintf('Table [%s] uses utf8mb4_unicode_ci.', $table),
        );

        $foreignKeyStatement = $pdo->prepare(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name '
            . 'AND REFERENCED_TABLE_NAME IS NOT NULL',
        );
        $foreignKeyStatement->execute(['table_name' => $table]);

        /** @var list<array<string, mixed>> $foreignKeys */
        $foreignKeys = $foreignKeyStatement->fetchAll(PDO::FETCH_ASSOC);
        mysqlPersistenceAssertSame([], $foreignKeys, sprintf('Table [%s] has no foreign keys.', $table));
    }
}

function mysqlPersistenceAssertNoResidue(PDO $pdo): void
{
    $statement = $pdo->prepare(
        'SELECT TABLE_NAME FROM information_schema.TABLES '
        . 'WHERE TABLE_SCHEMA = DATABASE() '
        . 'AND TABLE_NAME IN (:redirect_table, :override_table)',
    );
    $statement->execute([
        'redirect_table' => 'maa_seo_redirects',
        'override_table' => 'maa_seo_overrides',
    ]);

    /** @var list<array<string, mixed>> $remainingTables */
    $remainingTables = $statement->fetchAll(PDO::FETCH_ASSOC);
    mysqlPersistenceAssertSame([], $remainingTables, 'No package-owned test tables remain after cleanup.');
}

/** The error codes of the server decide what is a duplicate, and a wrong value in a row throws. */
function mysqlPersistenceVerifyErrorsAndWrongRows(PDO $pdo): void
{
    $redirects = new PdoRedirectRepository($pdo);
    $overrides = new PdoSeoOverrideRepository($pdo);
    $redirectId = $redirects->create(new CreateRedirectCommand('errors', 1, '/errors', 'article', '1'));
    $overrideId = $overrides->create(new CreateSeoOverrideCommand('errors', '1', 1, 'Title', null));

    foreach ([
        static fn(): int => $redirects->create(new CreateRedirectCommand('errors', 1, '/errors', 'article', '2')),
        static fn(): int => $overrides->create(new CreateSeoOverrideCommand('errors', '1', 1, 'Other', null)),
    ] as $create) {
        try {
            $create();
            throw new RuntimeException('A duplicate must throw.');
        } catch (SeoCodeAlreadyExistsException $exception) {
            $previous = $exception->getPrevious();
            mysqlPersistenceAssertTrue($previous instanceof PDOException && ($previous->errorInfo[1] ?? null) === 1062, 'The duplicate keeps the error of the server.');
        }
    }

    try {
        $pdo->exec('UPDATE maa_seo_redirects SET requested_slug = NULL WHERE id = ' . $redirectId);
        throw new RuntimeException('A NULL slug must throw.');
    } catch (PDOException $exception) {
        mysqlPersistenceAssertSame('23000', $exception->getCode(), 'A NULL slug has the SQLSTATE of a duplicate.');
        mysqlPersistenceAssertSame(false, StoredValue::isDuplicateRecord($exception), 'A NULL slug is no duplicate.');
    }

    $pdo->exec('UPDATE maa_seo_redirects SET http_status = 200 WHERE id = ' . $redirectId);
    mysqlPersistenceAssertThrows(SeoPersistenceException::class, static fn(): mixed => $redirects->findById($redirectId), 'A stored status of 200 throws');

    $redirects->hardDelete($redirectId);
    $overrides->hardDelete($overrideId);
}

function mysqlPersistenceVerifyRedirects(PDO $pdo): void
{
    $repository = new PdoRedirectRepository($pdo);
    $commands = new RedirectCommandService($repository);
    $queries = new RedirectQueryService($repository);

    $redirectId = $commands->create(new CreateRedirectCommand(
        'article',
        1,
        '/old-redirect',
        'article',
        'post-10',
    ));
    mysqlPersistenceAssertTrue($redirectId > 0, 'Redirect creation returns a positive inserted ID.');

    $redirect = $queries->getById($redirectId);
    mysqlPersistenceAssertSame('article', $redirect->entityType, 'Redirect entity type is persisted.');
    mysqlPersistenceAssertSame(1, $redirect->languageId, 'Redirect language is persisted.');
    mysqlPersistenceAssertSame('/old-redirect', $redirect->requestedSlug, 'Redirect requested slug is persisted.');
    mysqlPersistenceAssertSame('article', $redirect->targetEntityType, 'Redirect target type is persisted.');
    mysqlPersistenceAssertSame('post-10', $redirect->targetEntityId, 'Redirect target ID is persisted.');
    mysqlPersistenceAssertSame(301, $redirect->httpStatus, 'Redirect 301 status is persisted.');

    $activeRedirect = $queries->getActiveByRequestedSlug('article', 1, '/old-redirect');
    mysqlPersistenceAssertSame($redirectId, $activeRedirect->id, 'Active redirect lookup finds the persisted record.');

    $secondLanguageId = $commands->create(new CreateRedirectCommand(
        'article',
        2,
        '/old-redirect-fr',
        'article',
        'post-10-fr',
    ));
    mysqlPersistenceAssertTrue($secondLanguageId > 0, 'Second-language redirect creation returns a positive inserted ID.');

    mysqlPersistenceAssertThrows(
        SeoCodeAlreadyExistsException::class,
        static function () use ($commands): void {
            $commands->create(new CreateRedirectCommand('article', 1, '/old-redirect', 'article', 'post-duplicate'));
        },
        'Duplicate redirect identity maps to SeoCodeAlreadyExistsException',
    );

    $commands->update(new UpdateRedirectCommand($redirectId, 'article', 'post-11', 301));
    $updatedRedirect = $queries->getById($redirectId);
    mysqlPersistenceAssertSame('post-11', $updatedRedirect->targetEntityId, 'Redirect update persists changed target values.');

    $unchangedRedirectUpdate = new UpdateRedirectCommand($redirectId, 'article', 'post-11', 301);
    mysqlPersistenceAssertTrue($repository->update($unchangedRedirectUpdate), 'Unchanged redirect update reports a matched target');
    $commands->update($unchangedRedirectUpdate);
    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($commands): void {
            $commands->update(new UpdateRedirectCommand(999999, 'article', 'post-11', 301));
        },
        'Updating a missing redirect reports a missing target',
    );

    $goneId = $commands->create(new CreateRedirectCommand('article', 3, '/gone', null, null, 410));
    mysqlPersistenceAssertTrue($goneId > 0, '410 redirect creation returns a positive inserted ID.');
    $goneRedirect = $queries->getById($goneId);
    mysqlPersistenceAssertSame(410, $goneRedirect->httpStatus, 'Redirect 410 status is persisted.');
    mysqlPersistenceAssertSame(null, $goneRedirect->targetEntityType, '410 target entity type remains nullable.');
    mysqlPersistenceAssertSame(null, $goneRedirect->targetEntityId, '410 target entity ID remains nullable.');

    $temporaryId = $commands->create(new CreateRedirectCommand('article', 4, '/temporary', 'article', 'post-12', 307));
    mysqlPersistenceAssertSame(307, $queries->getById($temporaryId)->httpStatus, 'Temporary redirect status is persisted.');
    $commands->update(new UpdateRedirectCommand($temporaryId, 'article', 'post-12', 302));
    mysqlPersistenceAssertSame(302, $queries->getById($temporaryId)->httpStatus, 'Temporary redirect status is updated.');

    $commands->softDelete($redirectId);
    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($queries): void {
            $queries->getActiveByRequestedSlug('article', 1, '/old-redirect');
        },
        'Soft-deleted redirect disappears from active lookup',
    );
    mysqlPersistenceAssertTrue(is_string($queries->getById($redirectId)->deletedAt), 'Soft-deleted redirect has a deletion timestamp.');

    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($commands, $redirectId): void {
            $commands->softDelete($redirectId);
        },
        'Repeating redirect soft delete uses the service missing-target behavior',
    );
    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($commands, $unchangedRedirectUpdate): void {
            $commands->update($unchangedRedirectUpdate);
        },
        'Updating a soft-deleted redirect reports a missing target',
    );

    $recreatedId = $commands->create(new CreateRedirectCommand('article', 1, '/old-redirect', null, null, 410));
    mysqlPersistenceAssertSame($redirectId, $recreatedId, 'Creating a soft-deleted redirect again reuses its row.');
    $recreated = $queries->getActiveByRequestedSlug('article', 1, '/old-redirect');
    mysqlPersistenceAssertSame([410, null, null, null], [$recreated->httpStatus, $recreated->targetEntityType, $recreated->targetEntityId, $recreated->deletedAt], 'The redirect that is created again holds only the new values.');
    mysqlPersistenceAssertThrows(
        SeoCodeAlreadyExistsException::class,
        static function () use ($commands): void {
            $commands->create(new CreateRedirectCommand('article', 1, '/old-redirect', 'article', 'post-duplicate'));
        },
        'The redirect that was created again is active, so its identity is taken',
    );
    mysqlPersistenceAssertSame(410, $queries->getById($redirectId)->httpStatus, 'A rejected duplicate leaves the active redirect as it was.');
    $commands->softDelete($redirectId);

    $commands->hardDelete($redirectId);
    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($queries, $redirectId): void {
            $queries->getById($redirectId);
        },
        'Hard-deleted redirect is no longer found by ID',
    );
}

function mysqlPersistenceVerifyOverrides(PDO $pdo): void
{
    $repository = new PdoSeoOverrideRepository($pdo);
    $commands = new SeoOverrideCommandService($repository);
    $queries = new SeoOverrideQueryService($repository);

    $overrideId = $commands->create(new CreateSeoOverrideCommand('article', 'article-10', 1, null, null));
    mysqlPersistenceAssertTrue($overrideId > 0, 'SEO override creation returns a positive inserted ID.');
    $override = $queries->getById($overrideId);
    mysqlPersistenceAssertSame(null, $override->metaTitle, 'Nullable override title is persisted.');
    mysqlPersistenceAssertSame(null, $override->metaDescription, 'Nullable override description is persisted.');

    mysqlPersistenceAssertSame($overrideId, $queries->getActiveForEntity('article', 'article-10', 1)->id, 'Active SEO override lookup finds the persisted record.');

    $secondLanguageId = $commands->create(new CreateSeoOverrideCommand(
        'article',
        'article-10',
        2,
        'Titre français',
        'Description française',
    ));
    mysqlPersistenceAssertTrue($secondLanguageId > 0, 'Second-language SEO override creation returns a positive inserted ID.');
    mysqlPersistenceAssertSame(2, count($queries->listByEntity('article', 'article-10')), 'SEO override list-by-entity returns both languages.');
    $languageOneOverrides = $queries->listByEntity('article', 'article-10', 1);
    mysqlPersistenceAssertSame(1, count($languageOneOverrides), 'SEO override list filters by language.');
    mysqlPersistenceAssertSame($overrideId, $languageOneOverrides[0]->id, 'SEO override language filter returns the matching record.');

    mysqlPersistenceAssertThrows(
        SeoCodeAlreadyExistsException::class,
        static function () use ($commands): void {
            $commands->create(new CreateSeoOverrideCommand('article', 'article-10', 1, 'duplicate', 'duplicate'));
        },
        'Duplicate SEO override identity maps to SeoCodeAlreadyExistsException',
    );

    $commands->update(new UpdateSeoOverrideCommand($overrideId, 'Updated article title', 'Updated description.'));
    $updatedOverride = $queries->getById($overrideId);
    mysqlPersistenceAssertSame('Updated article title', $updatedOverride->metaTitle, 'SEO override update persists a changed title.');
    mysqlPersistenceAssertSame('Updated description.', $updatedOverride->metaDescription, 'SEO override update persists a changed description.');

    $unchangedOverrideUpdate = new UpdateSeoOverrideCommand($overrideId, 'Updated article title', 'Updated description.');
    mysqlPersistenceAssertTrue($repository->update($unchangedOverrideUpdate), 'Unchanged SEO override update reports a matched target');
    $commands->update($unchangedOverrideUpdate);
    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($commands): void {
            $commands->update(new UpdateSeoOverrideCommand(999999, 'Updated article title', null));
        },
        'Updating a missing SEO override reports a missing target',
    );

    $commands->softDelete($overrideId);
    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($queries): void {
            $queries->getActiveForEntity('article', 'article-10', 1);
        },
        'Soft-deleted SEO override disappears from active lookup',
    );
    mysqlPersistenceAssertSame([], $queries->listByEntity('article', 'article-10', 1), 'Soft-deleted SEO override disappears from the default active list.');
    $overridesIncludingDeleted = $queries->listByEntity('article', 'article-10', 1, true);
    mysqlPersistenceAssertSame(1, count($overridesIncludingDeleted), 'SEO override list can include deleted records.');
    mysqlPersistenceAssertSame($overrideId, $overridesIncludingDeleted[0]->id, 'Include-deleted SEO override list exposes the soft-deleted record.');
    mysqlPersistenceAssertTrue(is_string($overridesIncludingDeleted[0]->deletedAt), 'Soft-deleted SEO override has a deletion timestamp.');
    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($commands, $unchangedOverrideUpdate): void {
            $commands->update($unchangedOverrideUpdate);
        },
        'Updating a soft-deleted SEO override reports a missing target',
    );

    $recreatedId = $commands->create(new CreateSeoOverrideCommand('article', 'article-10', 1, 'New title', null));
    mysqlPersistenceAssertSame($overrideId, $recreatedId, 'Creating a soft-deleted SEO override again reuses its row.');
    $recreated = $queries->getActiveForEntity('article', 'article-10', 1);
    mysqlPersistenceAssertSame(['New title', null, null], [$recreated->metaTitle, $recreated->metaDescription, $recreated->deletedAt], 'The SEO override that is created again holds only the new values.');
    mysqlPersistenceAssertThrows(
        SeoCodeAlreadyExistsException::class,
        static function () use ($commands): void {
            $commands->create(new CreateSeoOverrideCommand('article', 'article-10', 1, 'duplicate', 'duplicate'));
        },
        'The SEO override that was created again is active, so its identity is taken',
    );
    mysqlPersistenceAssertSame('New title', $queries->getById($overrideId)->metaTitle, 'A rejected duplicate leaves the active SEO override as it was.');
    $commands->softDelete($overrideId);

    $commands->hardDelete($overrideId);
    mysqlPersistenceAssertThrows(
        SeoNotFoundException::class,
        static function () use ($queries, $overrideId): void {
            $queries->getById($overrideId);
        },
        'Hard-deleted SEO override is no longer found by ID',
    );
}

/** IDs and slugs that differ only in case or accents are different records. */
function mysqlPersistenceVerifyExactIdentifiers(PDO $pdo): void
{
    $overrides = new SeoOverrideCommandService(new PdoSeoOverrideRepository($pdo));
    $overrideQueries = new SeoOverrideQueryService(new PdoSeoOverrideRepository($pdo));
    foreach (['aB3xK9', 'Ab3Xk9'] as $id) {
        $overrides->create(new CreateSeoOverrideCommand('exact', $id, 1, "Title {$id}", null));
    }
    foreach (['aB3xK9', 'Ab3Xk9'] as $id) {
        mysqlPersistenceAssertSame("Title {$id}", $overrideQueries->getActiveForEntity('exact', $id, 1)->metaTitle, "Override of entity [{$id}] is its own record.");
    }

    $redirects = new RedirectCommandService(new PdoRedirectRepository($pdo));
    $redirectQueries = new RedirectQueryService(new PdoRedirectRepository($pdo));
    foreach (['cafe', 'café', 'Cafe', 'احمد', 'أحمد'] as $slug) {
        $redirects->create(new CreateRedirectCommand('exact', 1, $slug, 'exact', "id-{$slug}"));
    }
    foreach (['cafe', 'café', 'Cafe', 'احمد', 'أحمد'] as $slug) {
        mysqlPersistenceAssertSame("id-{$slug}", $redirectQueries->getActiveByRequestedSlug('exact', 1, $slug)->targetEntityId, "Redirect of [{$slug}] is its own record.");
    }
}

/**
 * A row deleted by another connection stays visible to plain reads in an older
 * Host transaction snapshot, but an update must still report it as missing.
 */
function mysqlPersistenceVerifyUpdatesInsideOlderSnapshot(PDO $pdo, PDO $otherConnection): void
{
    $redirects = new PdoRedirectRepository($pdo);
    $overrides = new PdoSeoOverrideRepository($pdo);
    $redirectId = $redirects->create(new CreateRedirectCommand('snapshot', 1, '/snapshot', 'article', 'post-1'));
    $overrideId = $overrides->create(new CreateSeoOverrideCommand('snapshot', 'article-1', 1, 'Title', 'Description'));

    $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();
    try {
        mysqlPersistenceAssertSame(null, $redirects->findById($redirectId)?->deletedAt, 'The snapshot starts with an active redirect.');
        mysqlPersistenceAssertSame(null, $overrides->findById($overrideId)?->deletedAt, 'The snapshot starts with an active SEO override.');

        mysqlPersistenceAssertTrue((new PdoRedirectRepository($otherConnection))->softDelete($redirectId), 'Another connection soft-deletes the redirect.');
        mysqlPersistenceAssertTrue((new PdoSeoOverrideRepository($otherConnection))->softDelete($overrideId), 'Another connection soft-deletes the SEO override.');
        mysqlPersistenceAssertSame(null, $redirects->findById($redirectId)?->deletedAt, 'The older snapshot still shows an active redirect.');
        mysqlPersistenceAssertSame(null, $overrides->findById($overrideId)?->deletedAt, 'The older snapshot still shows an active SEO override.');

        mysqlPersistenceAssertSame(
            false,
            $redirects->update(new UpdateRedirectCommand($redirectId, 'article', 'post-1', 301)),
            'Redirect update reports a target deleted after the snapshot as missing',
        );
        mysqlPersistenceAssertSame(
            false,
            $overrides->update(new UpdateSeoOverrideCommand($overrideId, 'Title', 'Description')),
            'SEO override update reports a target deleted after the snapshot as missing',
        );
    } finally {
        $pdo->rollBack();
    }
}

/**
 * @param PageDTO<AdminRedirectDTO>|PageDTO<AdminSeoOverrideDTO> $page
 *
 * @return list<int>
 */
function mysqlPersistencePageIds(PageDTO $page): array
{
    return array_map(static fn(AdminRedirectDTO|AdminSeoOverrideDTO $item): int => $item->id, $page->items);
}

/** The lists of an admin page: filters, search, order, pages, and deleted records. */
function mysqlPersistenceVerifyLists(PDO $pdo): void
{
    $pdo->exec('DELETE FROM maa_seo_redirects');
    $pdo->exec('DELETE FROM maa_seo_overrides');

    $services = [PDO::class => $pdo];
    foreach (SeoBindings::all() as $id => $factory) {
        $services[$id] = $factory($services);
    }
    $redirectList = $services[AdminRedirectListService::class] ?? null;
    $overrideList = $services[AdminSeoOverrideListService::class] ?? null;
    if (!$redirectList instanceof AdminRedirectListService || !$overrideList instanceof AdminSeoOverrideListService) {
        throw new RuntimeException('SeoBindings::all() has both list services.');
    }

    $empty = $redirectList->list(new AdminRedirectListCriteria(page: 3));
    mysqlPersistenceAssertSame([[], 1, 50, 0, 0, 0, false, false], [$empty->items, $empty->page, $empty->perPage, $empty->total, $empty->filtered, $empty->totalPages, $empty->hasNext, $empty->hasPrevious], 'An empty table has one empty page');

    $redirects = new PdoRedirectRepository($pdo);
    $a = $redirects->create(new CreateRedirectCommand('article', 1, '/Sale_100%', 'article', '1'));
    $b = $redirects->create(new CreateRedirectCommand('article', 2, '/sale-100', 'article', '2', 302));
    $c = $redirects->create(new CreateRedirectCommand('product', 1, '/a!b', 'article', '1'));
    $d = $redirects->create(new CreateRedirectCommand('product', 1, '/deleted', null, null, 410));
    $redirects->softDelete($d);
    // The times are set here, so two records do not get different seconds from the database.
    $pdo->exec("UPDATE maa_seo_redirects SET created_at = '2026-02-02' WHERE id IN ({$a}, {$c})");
    $pdo->exec("UPDATE maa_seo_redirects SET created_at = '2026-01-01' WHERE id = {$b}");

    mysqlPersistenceAssertSame([$c, $b, $a], mysqlPersistencePageIds($redirectList->list()), 'The newest redirect comes first, without the deleted one');
    foreach ([
        'the entity type' => [[$b, $a], new AdminRedirectListCriteria(entityType: 'article')],
        'the language' => [[$c, $a], new AdminRedirectListCriteria(languageId: 1)],
        'an unknown language' => [[], new AdminRedirectListCriteria(languageId: 0)],
        'an empty entity type' => [[], new AdminRedirectListCriteria(entityType: '')],
        'the target type' => [[], new AdminRedirectListCriteria(targetEntityType: 'product', targetEntityId: '1')],
        'the target' => [[$c, $a], new AdminRedirectListCriteria(targetEntityType: 'article', targetEntityId: '1')],
        'the status' => [[$b], new AdminRedirectListCriteria(httpStatus: 302)],
        'two filters' => [[$c], new AdminRedirectListCriteria(entityType: 'product', languageId: 1)],
        'deleted records' => [[$d, $c, $b, $a], new AdminRedirectListCriteria(includeDeleted: true)],
        'a search in another case' => [[$b, $a], new AdminRedirectListCriteria(search: 'SALE')],
        'an underscore as text' => [[$a], new AdminRedirectListCriteria(search: 'sale_')],
        'a percent sign as text' => [[$a], new AdminRedirectListCriteria(search: '0%')],
        'the escape character as text' => [[$c], new AdminRedirectListCriteria(search: 'a!b')],
        'an empty search' => [[$c, $b, $a], new AdminRedirectListCriteria(search: '')],
        'SQL as text' => [[], new AdminRedirectListCriteria(search: "' OR 1=1 -- ")],
        // Byte order: "/s" is after "/a", and "/S" is before it.
        'the slug order' => [[$b, $c, $a], new AdminRedirectListCriteria(sortBy: 'requested_slug', sortDirection: 'DESC')],
        'the creation order' => [[$b, $c, $a], new AdminRedirectListCriteria(sortBy: 'created_at', sortDirection: 'ASC')],
        'the oldest first' => [[$a, $b, $c], new AdminRedirectListCriteria(sortBy: 'id', sortDirection: 'asc')],
        'an unknown order' => [[$c, $b, $a], new AdminRedirectListCriteria(sortBy: 'id; DROP TABLE maa_seo_redirects', sortDirection: 'sideways')],
    ] as $label => [$expected, $criteria]) {
        mysqlPersistenceAssertSame($expected, mysqlPersistencePageIds($redirectList->list($criteria)), 'The redirect list handles ' . $label);
    }

    $second = $redirectList->list(new AdminRedirectListCriteria(entityType: 'article', page: 2, perPage: 1));
    mysqlPersistenceAssertSame([[$a], 2, 1, 3, 2, 2, false, true], [mysqlPersistencePageIds($second), $second->page, $second->perPage, $second->total, $second->filtered, $second->totalPages, $second->hasNext, $second->hasPrevious], 'The second page has the numbers of the list');
    $past = $redirectList->list(new AdminRedirectListCriteria(page: 9, perPage: 100000));
    mysqlPersistenceAssertSame([1, 200], [$past->page, $past->perPage], 'A page after the end is the first one, and a page has at most 200 records');
    $first = $redirectList->list(new AdminRedirectListCriteria(perPage: 1))->items[0] ?? null;
    mysqlPersistenceAssertSame(['/a!b', 'article', '1', 301, false], [$first?->requestedSlug, $first?->targetEntityType, $first?->targetEntityId, $first?->httpStatus, $first?->isDeleted], 'The list has the values of the record');

    $overrides = new PdoSeoOverrideRepository($pdo);
    $e = $overrides->create(new CreateSeoOverrideCommand('article', '10', 1, 'Red Mug', null));
    $f = $overrides->create(new CreateSeoOverrideCommand('article', '10', 2, null, 'A blue mug'));
    $g = $overrides->create(new CreateSeoOverrideCommand('product', '11', 1, 'Plate', 'White'));
    $overrides->softDelete($g);
    foreach ([$e => ['2026-01-01', '2026-03-03'], $f => ['2026-03-03', '2026-01-01'], $g => ['2026-02-02', '2026-02-02']] as $id => [$created, $updated]) {
        $pdo->exec("UPDATE maa_seo_overrides SET created_at = '{$created}', updated_at = '{$updated}' WHERE id = {$id}");
    }
    foreach ([
        'no filter' => [[$f, $e], new AdminSeoOverrideListCriteria()],
        'the entity' => [[$f, $e], new AdminSeoOverrideListCriteria(entityType: 'article', entityId: '10')],
        'the entity type alone' => [[$f, $e], new AdminSeoOverrideListCriteria(entityType: 'article', includeDeleted: true)],
        'the entity ID alone' => [[$g], new AdminSeoOverrideListCriteria(entityId: '11', includeDeleted: true)],
        'the creation order' => [[$f, $g, $e], new AdminSeoOverrideListCriteria(sortBy: 'created_at', includeDeleted: true)],
        'the update order' => [[$e, $g, $f], new AdminSeoOverrideListCriteria(sortBy: 'updated_at', includeDeleted: true)],
        'the language' => [[$f], new AdminSeoOverrideListCriteria(languageId: 2)],
        'a search in the title and the description' => [[$f, $e], new AdminSeoOverrideListCriteria(search: 'MUG')],
        'a search across the title and the description' => [[], new AdminSeoOverrideListCriteria(search: 'platewhite', includeDeleted: true)],
        'deleted records' => [[$g, $f, $e], new AdminSeoOverrideListCriteria(includeDeleted: true)],
        // The two records of entity 10 are equal, so the newest ID comes first.
        'the entity order' => [[$f, $e, $g], new AdminSeoOverrideListCriteria(sortBy: 'entity_id', sortDirection: 'ASC', includeDeleted: true)],
    ] as $label => [$expected, $criteria]) {
        mysqlPersistenceAssertSame($expected, mysqlPersistencePageIds($overrideList->list($criteria)), 'The override list handles ' . $label);
    }

    $pdo->exec('UPDATE maa_seo_redirects SET http_status = 200 WHERE id = ' . $a);
    mysqlPersistenceAssertThrows(SeoPersistenceException::class, static fn(): mixed => $redirectList->list(), 'The list refuses a damaged row');

    $pdo->exec('DELETE FROM maa_seo_redirects');
    $pdo->exec('DELETE FROM maa_seo_overrides');
}

/** Runs the backup of the guide with pages of two records, while another connection deletes a record after the first page. */
function mysqlPersistenceVerifyGuideBackup(PDO $pdo, PDO $otherConnection): void
{
    $guide = (string) file_get_contents(dirname(__DIR__, 2) . '/docs/guides/usage/redirects-and-admin.md');
    if (preg_match('/^```php\n((?:(?!```).)*\$readAll = .*?)^```$/ms', $guide, $match) !== 1) {
        throw new RuntimeException('The guide has no backup example.');
    }

    $redirects = new PdoRedirectRepository($pdo);
    $ids = [];
    foreach (['/1', '/2', '/3', '/4', '/5'] as $slug) {
        $ids[] = $redirects->create(new CreateRedirectCommand('backup', 1, $slug, 'article', '1'));
    }
    $redirects->softDelete($ids[4]);
    $overrideId = (new PdoSeoOverrideRepository($pdo))->create(new CreateSeoOverrideCommand('backup', '1', 1, 'Title', null));

    $redirectList = static fn(int $deleteAfterPage): AdminRedirectListService => new AdminRedirectListService(new class (new PdoAdminRedirectListRepository($pdo), $otherConnection, $ids[$deleteAfterPage - 1], $deleteAfterPage) implements AdminRedirectListRepositoryInterface {
        public function __construct(private readonly AdminRedirectListRepositoryInterface $inner, private readonly PDO $otherConnection, private readonly int $deletedId, private readonly int $deleteAfterPage) {}

        public function list(AdminRedirectListCriteria $criteria): PageDTO
        {
            $page = $this->inner->list(new AdminRedirectListCriteria(includeDeleted: $criteria->includeDeleted, page: $criteria->page, perPage: 2, sortDirection: $criteria->sortDirection));
            if ($criteria->page === $this->deleteAfterPage) {
                (new PdoRedirectRepository($this->otherConnection))->hardDelete($this->deletedId);
            }

            return $page;
        }
    });
    $overrideList = new AdminSeoOverrideListService(new PdoAdminSeoOverrideListRepository($pdo));
    $exporter = new SeoMetadataExporter();
    $run = static function (string $code, array $variables): mixed {
        extract($variables);

        return eval($code . 'return $json;');
    };
    $json = $run($match[1], ['pdo' => $pdo, 'redirectList' => $redirectList(1), 'overrideList' => $overrideList, 'exporter' => $exporter]);
    $export = is_string($json) ? json_decode($json, true) : null;
    $data = is_array($export) && is_array($export['data'] ?? null) ? $export['data'] : [];
    mysqlPersistenceAssertSame($ids, array_column(is_array($data['redirects'] ?? null) ? $data['redirects'] : [], 'id'), 'The backup has every redirect once');
    mysqlPersistenceAssertSame([$overrideId], array_column(is_array($data['seo_overrides'] ?? null) ? $data['seo_overrides'] : [], 'id'), 'The backup has every override once');
    mysqlPersistenceAssertTrue(!$pdo->inTransaction(), 'The backup closes its transaction');

    // Without the transaction, a delete after page 2 of 3 leaves two pages, and page 3 would be the first one again.
    $redirects->create(new CreateRedirectCommand('backup', 1, '/6', 'article', '1'));
    $withoutTransaction = str_replace(['$pdo->beginTransaction();', '$pdo->rollBack();'], '', $match[1]);
    $message = '';
    try {
        $run($withoutTransaction, ['pdo' => $pdo, 'redirectList' => $redirectList(2), 'overrideList' => $overrideList, 'exporter' => $exporter]);
    } catch (RuntimeException $exception) {
        $message = $exception->getMessage();
    }
    mysqlPersistenceAssertSame('The records changed during the backup. Start it again.', $message, 'The backup stops when the records change');

    $pdo->exec('DELETE FROM maa_seo_redirects');
    $pdo->exec('DELETE FROM maa_seo_overrides');
}

$dsn = mysqlPersistenceRequiredEnvironmentValue('MAATIFY_SEO_TEST_DB_DSN');
$user = mysqlPersistenceRequiredEnvironmentValue('MAATIFY_SEO_TEST_DB_USER');
$password = mysqlPersistenceRequiredEnvironmentValue('MAATIFY_SEO_TEST_DB_PASSWORD');
mysqlPersistenceValidateDsn($dsn);

if (! in_array('mysql', PDO::getAvailableDrivers(), true)) {
    throw new RuntimeException('MySQL Integration requires the PDO MySQL driver (pdo_mysql).');
}

$pdoOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
$pdo = new PDO($dsn, $user, $password, $pdoOptions);

mysqlPersistenceAssertSame('mysql', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME), 'Integration connection uses PDO MySQL.');
$versionStatement = $pdo->query('SELECT VERSION()');
if ($versionStatement === false) {
    throw new RuntimeException('Could not read MySQL server version.');
}
$serverVersion = $versionStatement->fetchColumn();
if (! is_string($serverVersion) || stripos($serverVersion, 'mariadb') !== false) {
    throw new RuntimeException('Persistence Integration requires a real MySQL server, not MariaDB or another PDO driver.');
}

try {
    // MySQL DDL commits independently of ordinary transactions; cleanup is explicit.
    mysqlPersistenceDropOwnedTables($pdo);

    $repositoryRoot = dirname(__DIR__, 2);
    $schemaFiles = [
        'maa_seo_redirects' => $repositoryRoot . '/schema/maa_seo_redirects.sql',
        'maa_seo_overrides' => $repositoryRoot . '/schema/maa_seo_overrides.sql',
    ];

    foreach ($schemaFiles as $table => $schemaFile) {
        $schemaSql = file_get_contents($schemaFile);
        if (! is_string($schemaSql) || trim($schemaSql) === '') {
            throw new RuntimeException(sprintf('Could not load shipped schema file for [%s] at [%s].', $table, $schemaFile));
        }

        if ($pdo->exec($schemaSql) === false) {
            throw new RuntimeException(sprintf('Shipped schema file for [%s] did not execute.', $table));
        }
    }

    mysqlPersistenceVerifySchemas($pdo);
    mysqlPersistenceVerifyRedirects($pdo);
    mysqlPersistenceVerifyOverrides($pdo);
    mysqlPersistenceVerifyExactIdentifiers($pdo);
    mysqlPersistenceVerifyLists($pdo);
    $emulated = new PDO($dsn, $user, $password, [PDO::ATTR_EMULATE_PREPARES => true]);
    mysqlPersistenceVerifyLists($emulated);
    mysqlPersistenceVerifyGuideBackup($pdo, $emulated);
    $silent = new PDO($dsn, $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
    mysqlPersistenceAssertThrows(SeoConfigurationException::class, static fn(): object => new PdoAdminRedirectListRepository($silent), 'The redirect list refuses a connection without exceptions');
    mysqlPersistenceAssertThrows(SeoConfigurationException::class, static fn(): object => new PdoAdminSeoOverrideListRepository($silent), 'The override list refuses a connection without exceptions');
    mysqlPersistenceVerifyErrorsAndWrongRows($pdo);
    mysqlPersistenceVerifyUpdatesInsideOlderSnapshot($pdo, new PDO($dsn, $user, $password, $pdoOptions));
} finally {
    try {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    } finally {
        mysqlPersistenceDropOwnedTables($pdo);
    }
}

mysqlPersistenceAssertTrue(! $pdo->inTransaction(), 'No PDO transaction remains open after Integration cleanup.');
mysqlPersistenceAssertNoResidue($pdo);

fwrite(STDOUT, "Real MySQL persistence Integration passed; all package tables were cleaned up.\n");
