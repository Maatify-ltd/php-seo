<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;

/*
 * An export can hold soft-deleted records. The import skips them, so they do not come back as active records.
 */

function importDeletedRowsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$redirects = new class implements RedirectRepositoryInterface {
    /** @var list<string> */
    public array $created = [];

    public function create(CreateRedirectCommand $command): int
    {
        $this->created[] = $command->requestedSlug;

        return count($this->created);
    }
    public function update(UpdateRedirectCommand $command): bool
    {
        return false;
    }
    public function findById(int $id): ?RedirectDTO
    {
        return null;
    }
    public function findActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): ?RedirectDTO
    {
        return null;
    }
    public function findByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return [];
    }
    public function softDelete(int $id): bool
    {
        return false;
    }
    public function hardDelete(int $id): bool
    {
        return false;
    }
};
$overrides = new class implements SeoOverrideRepositoryInterface {
    /** @var list<string> */
    public array $created = [];

    public function create(CreateSeoOverrideCommand $command): int
    {
        $this->created[] = $command->entityId;

        return count($this->created);
    }
    public function update(UpdateSeoOverrideCommand $command): bool
    {
        return false;
    }
    public function findById(int $id): ?SeoOverrideDTO
    {
        return null;
    }
    public function findActiveForEntity(string $entityType, string $entityId, int $languageId): ?SeoOverrideDTO
    {
        return null;
    }
    public function findByEntity(string $entityType, string $entityId, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return [];
    }
    public function softDelete(int $id): bool
    {
        return false;
    }
    public function hardDelete(int $id): bool
    {
        return false;
    }
};

$date = '2026-01-01 00:00:00';
$exporter = new SeoMetadataExporter();
$json = $exporter->toJson($exporter->export(
    [new SeoOverrideDTO(1, 'product', 'active', 1, 'Title', null, $date, $date, null), new SeoOverrideDTO(2, 'product', 'deleted', 1, 'Title', null, $date, $date, $date)],
    [new RedirectDTO(1, 'product', 1, '/deleted', 'product', '3', 301, $date, $date), new RedirectDTO(2, 'product', 1, '/active', 'product', '2', 301, $date, null)],
));

$importer = new SeoMetadataImporter($overrides, $redirects);
$dryRun = $importer->importJson($json, true);
importDeletedRowsAssertSame('a dry run counts the rows as the import does', [2, 2, 0], [$dryRun->created, $dryRun->skipped, $dryRun->failed]);
$result = $importer->importJson($json);
importDeletedRowsAssertSame('counts', [2, 2, 0], [$result->created, $result->skipped, $result->failed]);
importDeletedRowsAssertSame('active override', ['active'], $overrides->created);
importDeletedRowsAssertSame('active redirect', ['/active'], $redirects->created);

$payload = ['schema_version' => '2.0', 'data' => ['seo_overrides' => [], 'redirects' => [['entity_type' => 'product', 'language_id' => 1, 'requested_slug' => '/a', 'target_entity_type' => 'product', 'target_entity_id' => '2', 'http_status' => 301, 'deleted_at' => true]]]];
$result = $importer->importArray($payload);
importDeletedRowsAssertSame('deleted_at of a wrong type is an error', [0, 0, 1], [$result->created, $result->skipped, $result->failed]);
importDeletedRowsAssertSame('nothing was written', ['/active'], $redirects->created);

echo "Import deleted rows tests passed\n";
