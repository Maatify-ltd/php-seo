<?php

declare(strict_types=1);

namespace Maatify\Seo\MetadataTransfer\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Exception\SeoConflictException;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\MetadataTransfer\DTO\SeoMetadataExportDTO;
use Maatify\Seo\MetadataTransfer\DTO\SeoMetadataImportResultDTO;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;

/** Validates an export and creates its records. A dry run validates and counts without writing. */
final class SeoMetadataImporter
{
    /** Without a repository, the records of its kind are counted as skipped. validate() and a dry run need none. */
    public function __construct(
        private ?SeoOverrideRepositoryInterface $seoOverrideRepository = null,
        private ?RedirectRepositoryInterface $redirectRepository = null,
    ) {}

    /** Reads the JSON of SeoMetadataExporter::toJson(). Text that is not valid JSON gives a result with an error, not an exception. */
    public function importJson(string $json, bool $dryRun = false): SeoMetadataImportResultDTO
    {
        try {
            // Some editors write a byte order mark at the start of a file.
            $decoded = json_decode(str_starts_with($json, "\u{FEFF}") ? substr($json, 3) : $json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            return new SeoMetadataImportResultDTO(failed: 1, errors: ['Invalid JSON: ' . $exception->getMessage()], dryRun: $dryRun);
        }

        if (!is_array($decoded)) {
            return new SeoMetadataImportResultDTO(failed: 1, errors: ['Import payload must decode to an object.'], dryRun: $dryRun);
        }

        return $this->importArray($this->normalizeStringKeyArray($decoded), $dryRun);
    }

    /**
     * Creates the records of an export. Nothing is written when a row has a wrong form. After that check, a row that fails,
     * such as a duplicate, is reported in the errors, and the other rows are still written.
     *
     * Any other error, such as a lost connection, stops the import and reaches you. The rows before it stay written, unless you
     * run the import in a transaction and roll it back.
     *
     * A row with a `deleted_at` value is counted as skipped, so a deleted record does not come back. Every row of a kind that
     * has no repository in the constructor is also skipped, without an error. A dry run needs no repository.
     *
     * @param array<string, mixed> $payload
     */
    public function importArray(array $payload, bool $dryRun = false): SeoMetadataImportResultDTO
    {
        $errors = $this->validate($payload);
        if ($errors !== []) {
            return new SeoMetadataImportResultDTO(failed: count($errors), errors: $errors, dryRun: $dryRun);
        }

        $data = $this->normalizeValidatedPayload($payload);
        $created = 0;
        $skipped = 0;
        $failed = 0;
        /** @var list<string> $importErrors */
        $importErrors = [];

        foreach ($data['seo_overrides'] as $index => $row) {
            if ($row['deleted_at'] !== null || (!$dryRun && $this->seoOverrideRepository === null)) {
                $skipped++;
                continue;
            }

            try {
                $command = new CreateSeoOverrideCommand(
                    $row['entity_type'],
                    $row['entity_id'],
                    $row['language_id'],
                    $row['meta_title'],
                    $row['meta_description'],
                );
                if (!$dryRun) {
                    $this->seoOverrideRepository->create($command);
                }
                $created++;
            } catch (SeoInvalidArgumentException|SeoCodeAlreadyExistsException|SeoConflictException $exception) {
                $failed++;
                $importErrors[] = 'seo_overrides[' . $index . ']: ' . $exception->getMessage();
            }
        }

        foreach ($data['redirects'] as $index => $row) {
            if ($row['deleted_at'] !== null || (!$dryRun && $this->redirectRepository === null)) {
                $skipped++;
                continue;
            }

            try {
                $command = new CreateRedirectCommand(
                    $row['entity_type'],
                    $row['language_id'],
                    $row['requested_slug'],
                    $row['target_entity_type'],
                    $row['target_entity_id'],
                    $row['http_status'],
                );
                if (!$dryRun) {
                    $this->redirectRepository->create($command);
                }
                $created++;
            } catch (SeoInvalidArgumentException|SeoCodeAlreadyExistsException|SeoConflictException $exception) {
                $failed++;
                $importErrors[] = 'redirects[' . $index . ']: ' . $exception->getMessage();
            }
        }

        // Current repository contracts expose create-only import operations; updates are intentionally not reported.
        return new SeoMetadataImportResultDTO($created, 0, $skipped, $failed, $importErrors, $dryRun);
    }

    /**
     * Returns the problems in the form of an export, or an empty list. It does not check the limits of a value, the status and
     * target of a redirect, or duplicates in the database. importArray() with $dryRun also checks everything except the
     * duplicates.
     *
     * @param array<string, mixed> $payload
     * @return list<string>
     */
    public function validate(array $payload): array
    {
        /** @var list<string> $errors */
        $errors = [];

        if (($payload['schema_version'] ?? null) !== SeoMetadataExportDTO::SCHEMA_VERSION) {
            $errors[] = 'Unsupported or missing schema_version.';
        }

        $data = $payload['data'] ?? null;
        if (!is_array($data)) {
            $errors[] = 'Missing data object.';
            return $errors;
        }

        foreach (['seo_overrides', 'redirects'] as $section) {
            $rows = $data[$section] ?? null;
            if (!is_array($rows) || !array_is_list($rows)) {
                $errors[] = 'Missing data.' . $section . ' list.';
            }
        }

        if ($errors !== []) {
            return $errors;
        }

        /** @var array{seo_overrides:list<mixed>, redirects:list<mixed>} $typedData */
        $typedData = $data;
        foreach ($typedData['seo_overrides'] as $index => $row) {
            if (!is_array($row)) {
                $errors[] = 'Invalid seo_overrides[' . $index . '] row.';
                continue;
            }
            array_push($errors, ...$this->validateSeoOverrideRow($this->normalizeStringKeyArray($row), $index));
        }

        foreach ($typedData['redirects'] as $index => $row) {
            if (!is_array($row)) {
                $errors[] = 'Invalid redirects[' . $index . '] row.';
                continue;
            }
            array_push($errors, ...$this->validateRedirectRow($this->normalizeStringKeyArray($row), $index));
        }

        return $errors;
    }

    /**
     * Leaves out the entries with an integer key, which no field of an export has.
     *
     * @param array<array-key, mixed> $row
     * @return array<string, mixed>
     */
    private function normalizeStringKeyArray(array $row): array
    {
        $normalized = [];
        foreach ($row as $key => $value) {
            if (is_string($key)) {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    /**
     * Adds null for each optional field that a row does not have. Call it only after validate() returned no error.
     *
     * @param array<string, mixed> $payload
     * @return array{seo_overrides:list<array{entity_type:string, entity_id:string, language_id:int, meta_title:?string, meta_description:?string, deleted_at:?string}>, redirects:list<array{entity_type:string, language_id:int, requested_slug:string, target_entity_type:?string, target_entity_id:?string, http_status:int, deleted_at:?string}>}
     */
    private function normalizeValidatedPayload(array $payload): array
    {
        /** @var array{seo_overrides:list<array{entity_type:string, entity_id:string, language_id:int, meta_title?:?string, meta_description?:?string, deleted_at?:?string}>, redirects:list<array{entity_type:string, language_id:int, requested_slug:string, target_entity_type?:?string, target_entity_id?:?string, http_status:int, deleted_at?:?string}>} $data */
        $data = $payload['data'];

        return [
            'seo_overrides' => array_map(static fn(array $row): array => [
                'entity_type' => $row['entity_type'],
                'entity_id' => $row['entity_id'],
                'language_id' => $row['language_id'],
                'meta_title' => $row['meta_title'] ?? null,
                'meta_description' => $row['meta_description'] ?? null,
                'deleted_at' => $row['deleted_at'] ?? null,
            ], $data['seo_overrides']),
            'redirects' => array_map(static fn(array $row): array => [
                'entity_type' => $row['entity_type'],
                'language_id' => $row['language_id'],
                'requested_slug' => $row['requested_slug'],
                'target_entity_type' => $row['target_entity_type'] ?? null,
                'target_entity_id' => $row['target_entity_id'] ?? null,
                'http_status' => $row['http_status'],
                'deleted_at' => $row['deleted_at'] ?? null,
            ], $data['redirects']),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return list<string>
     */
    private function validateSeoOverrideRow(array $row, int $index): array
    {
        $errors = [];
        $this->appendRequiredStringError($errors, $row, 'entity_type', 'seo_overrides', $index);
        $this->appendRequiredStringError($errors, $row, 'entity_id', 'seo_overrides', $index);
        $this->appendRequiredPositiveIntError($errors, $row, 'language_id', 'seo_overrides', $index);
        $this->appendOptionalStringError($errors, $row, 'meta_title', 'seo_overrides', $index);
        $this->appendOptionalStringError($errors, $row, 'meta_description', 'seo_overrides', $index);
        $this->appendOptionalStringError($errors, $row, 'deleted_at', 'seo_overrides', $index);

        return $errors;
    }

    /**
     * @param array<string, mixed> $row
     * @return list<string>
     */
    private function validateRedirectRow(array $row, int $index): array
    {
        $errors = [];
        $this->appendRequiredStringError($errors, $row, 'entity_type', 'redirects', $index);
        $this->appendRequiredPositiveIntError($errors, $row, 'language_id', 'redirects', $index);
        $this->appendRequiredStringError($errors, $row, 'requested_slug', 'redirects', $index);
        $this->appendOptionalStringError($errors, $row, 'target_entity_type', 'redirects', $index);
        $this->appendOptionalStringError($errors, $row, 'target_entity_id', 'redirects', $index);
        $this->appendRequiredPositiveIntError($errors, $row, 'http_status', 'redirects', $index);
        $this->appendOptionalStringError($errors, $row, 'deleted_at', 'redirects', $index);

        return $errors;
    }

    /**
     * @param list<string> $errors
     * @param array<string, mixed> $row
     */
    private function appendRequiredStringError(array &$errors, array $row, string $field, string $section, int $index): void
    {
        if (!$this->hasRequiredStringField($row, $field)) {
            $errors[] = $section . '[' . $index . '].' . $field . ' must be a non-empty string.';
        }
    }

    /**
     * @param list<string> $errors
     * @param array<string, mixed> $row
     */
    private function appendOptionalStringError(array &$errors, array $row, string $field, string $section, int $index): void
    {
        if (array_key_exists($field, $row) && $row[$field] !== null && !is_string($row[$field])) {
            $errors[] = $section . '[' . $index . '].' . $field . ' must be a string or null.';
        }
    }

    /**
     * @param list<string> $errors
     * @param array<string, mixed> $row
     */
    private function appendRequiredPositiveIntError(array &$errors, array $row, string $field, string $section, int $index): void
    {
        if (!$this->hasPositiveIntField($row, $field)) {
            $errors[] = $section . '[' . $index . '].' . $field . ' must be a positive integer.';
        }
    }

    /** @param array<string, mixed> $row */
    private function hasRequiredStringField(array $row, string $field): bool
    {
        return isset($row[$field]) && is_string($row[$field]) && !BlankText::isBlank($row[$field]);
    }

    /** @param array<string, mixed> $row */
    private function hasPositiveIntField(array $row, string $field): bool
    {
        return isset($row[$field]) && is_int($row[$field]) && $row[$field] > 0;
    }
}
