<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\MetadataTransfer\DTO\SeoMetadataExportDTO;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;

/*
 * The commands reject a text that is longer than its column, and the limits are those of the SQL files.
 */

function storedFieldLengthFail(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

/** @var array<string, array{string, string, callable(string): object}> $fields */
$fields = [
    'redirect entityType' => ['maa_seo_redirects', 'entity_type', static fn(string $value) => new CreateRedirectCommand($value, 1, 'a', 'b', '1')],
    'redirect requestedSlug' => ['maa_seo_redirects', 'requested_slug', static fn(string $value) => new CreateRedirectCommand('a', 1, $value, 'b', '1')],
    'redirect targetEntityType' => ['maa_seo_redirects', 'target_entity_type', static fn(string $value) => new CreateRedirectCommand('a', 1, 'a', $value, '1')],
    'redirect targetEntityId' => ['maa_seo_redirects', 'target_entity_id', static fn(string $value) => new CreateRedirectCommand('a', 1, 'a', 'b', $value)],
    'updated targetEntityType' => ['maa_seo_redirects', 'target_entity_type', static fn(string $value) => new UpdateRedirectCommand(1, $value, '1', 301)],
    'updated targetEntityId' => ['maa_seo_redirects', 'target_entity_id', static fn(string $value) => new UpdateRedirectCommand(1, 'b', $value, 301)],
    'override entityType' => ['maa_seo_overrides', 'entity_type', static fn(string $value) => new CreateSeoOverrideCommand($value, '1', 1, null, null)],
    'override entityId' => ['maa_seo_overrides', 'entity_id', static fn(string $value) => new CreateSeoOverrideCommand('a', $value, 1, null, null)],
    'override metaTitle' => ['maa_seo_overrides', 'meta_title', static fn(string $value) => new CreateSeoOverrideCommand('a', '1', 1, $value, null)],
    'updated metaTitle' => ['maa_seo_overrides', 'meta_title', static fn(string $value) => new UpdateSeoOverrideCommand(1, $value, null)],
];
foreach ($fields as $label => [$table, $column, $create]) {
    $sql = (string) file_get_contents(dirname(__DIR__) . "/schema/{$table}.sql");
    if (preg_match("/^ +`{$column}` VARCHAR\\((\\d+)\\)/m", $sql, $matches) !== 1) {
        storedFieldLengthFail("No column {$table}.{$column}");
    }

    $limit = (int) $matches[1];
    $name = substr((string) strrchr($label, ' '), 1);
    $create(str_repeat('ي', $limit));
    try {
        $create(str_repeat('ي', $limit + 1));
        $message = null;
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    if ($message !== "Field [{$name}] is invalid: Expected at most {$limit} characters, " . ($limit + 1) . ' given.') {
        storedFieldLengthFail("Assertion failed: {$label}: " . var_export($message, true));
    }
}

// The description is a TEXT column, which holds bytes: an Arabic letter takes two of them.
$descriptions = [
    static fn(string $value) => new CreateSeoOverrideCommand('a', '1', 1, null, $value),
    static fn(string $value) => new UpdateSeoOverrideCommand(1, null, $value),
];
foreach ($descriptions as $create) {
    $create(str_repeat('a', 65535));
    try {
        $create(str_repeat('ي', 32768));
        storedFieldLengthFail('Assertion failed: a long description was accepted');
    } catch (SeoInvalidArgumentException $exception) {
        if ($exception->getMessage() !== 'Field [metaDescription] is invalid: Expected at most 65535 bytes, 65536 given.') {
            storedFieldLengthFail('Assertion failed: ' . $exception->getMessage());
        }
    }
}

// A dry run reports a row that the import cannot store.
$result = (new SeoMetadataImporter())->importArray(['schema_version' => SeoMetadataExportDTO::SCHEMA_VERSION, 'data' => ['seo_overrides' => [], 'redirects' => [
    ['entity_type' => 'page', 'language_id' => 1, 'requested_slug' => str_repeat('a', 256), 'target_entity_type' => 'page', 'target_entity_id' => '1', 'http_status' => 301],
]]], true);
if ([$result->created, $result->failed] !== [0, 1]) {
    storedFieldLengthFail('Assertion failed: dry run: ' . json_encode($result->jsonSerialize()));
}

echo "Stored field length tests passed\n";
