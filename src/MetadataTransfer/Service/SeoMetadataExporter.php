<?php

declare(strict_types=1);

namespace Maatify\Seo\MetadataTransfer\Service;

use Maatify\Seo\Common\Service\OptionNames;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\MetadataTransfer\DTO\SeoMetadataExportDTO;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;

/** Exports SEO overrides and redirects as data or JSON. It does not read the database, so pass the records to it. */
final class SeoMetadataExporter
{
    /** The most problems in one error message. */
    private const MAX_ERRORS = 20;

    private const KEYS = [
        'seo_overrides' => ['id', 'entity_type', 'entity_id', 'language_id', 'meta_title', 'meta_description', 'created_at', 'updated_at', 'deleted_at'],
        'redirects' => ['id', 'entity_type', 'language_id', 'requested_slug', 'target_entity_type', 'target_entity_id', 'http_status', 'created_at', 'deleted_at'],
    ];

    /**
     * Puts both kinds of records in one export. Accepts the DTOs of the query services, or arrays with the same keys, such as
     * rows that you read from the tables. An ID or a number may be an integer or its text.
     *
     * @param list<SeoOverrideDTO|array<string, mixed>> $seoOverrides
     * @param list<RedirectDTO|array<string, mixed>> $redirects
     * @throws SeoInvalidArgumentException When a row has an unknown key or is not a DTO or an array, or when the importer would refuse it.
     */
    public function export(array $seoOverrides = [], array $redirects = []): SeoMetadataExportDTO
    {
        $export = new SeoMetadataExportDTO(
            SeoMetadataExportDTO::SCHEMA_VERSION,
            gmdate('c'),
            $this->normalizeSeoOverrides($seoOverrides),
            $this->normalizeRedirects($redirects),
        );

        // A backup must not fail only when it is restored.
        $errors = (new SeoMetadataImporter())->importArray($export->toArray(), true)->errors;
        if ($errors !== []) {
            throw SeoInvalidArgumentException::invalidValue('export', 'The import would refuse it: ' . self::describeErrors($errors, $export));
        }

        return $export;
    }

    /**
     * Names the wrong rows with their position and, when they have one, their ID in the table.
     *
     * @param non-empty-list<string> $errors
     */
    private static function describeErrors(array $errors, SeoMetadataExportDTO $export): string
    {
        $described = [];
        foreach (array_slice($errors, 0, self::MAX_ERRORS) as $error) {
            $id = null;
            if (preg_match('/(seo_overrides|redirects)\[(\d+)]/', $error, $matches) === 1) {
                $rows = $matches[1] === 'redirects' ? $export->redirects : $export->seoOverrides;
                $id = $rows[(int) $matches[2]]['id'] ?? null;
            }
            $described[] = $error . (is_int($id) ? " (id {$id})" : '');
        }
        $more = count($errors) - self::MAX_ERRORS;

        return implode(' ', $described) . ($more > 0 ? " And {$more} more." : '');
    }

    /**
     * Does the same as export(), with an empty list of redirects.
     *
     * @param list<SeoOverrideDTO|array<string, mixed>> $seoOverrides
     * @throws SeoInvalidArgumentException When export() refuses a row.
     */
    public function exportSeoOverrides(array $seoOverrides): SeoMetadataExportDTO
    {
        return $this->export($seoOverrides);
    }

    /**
     * Does the same as export(), with an empty list of SEO overrides.
     *
     * @param list<RedirectDTO|array<string, mixed>> $redirects
     * @throws SeoInvalidArgumentException When export() refuses a row.
     */
    public function exportRedirects(array $redirects): SeoMetadataExportDTO
    {
        return $this->export([], $redirects);
    }

    /**
     * Returns the JSON that SeoMetadataImporter::importJson() reads.
     *
     * @param SeoMetadataExportDTO|array<string, mixed> $export
     * @throws SeoInvalidArgumentException When JSON cannot hold a value, such as a text that is not valid UTF-8.
     */
    public function toJson(SeoMetadataExportDTO|array $export): string
    {
        $payload = $export instanceof SeoMetadataExportDTO ? $export->toArray() : $export;
        try {
            return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (\JsonException $exception) {
            throw SeoInvalidArgumentException::invalidValue(self::failingField($payload, 'export'), 'JSON cannot hold the value: ' . $exception->getMessage() . '.');
        }
    }

    /**
     * Returns the path of the first value that JSON cannot hold, such as `export.data.redirects.2.requested_slug`.
     *
     * @param array<array-key, mixed> $values
     */
    private static function failingField(array $values, string $field): string
    {
        foreach ($values as $key => $value) {
            if (json_encode($value) === false) {
                // An array that is too deep or contains itself has no single value to name.
                if (in_array(json_last_error(), [JSON_ERROR_DEPTH, JSON_ERROR_RECURSION], true)) {
                    return $field;
                }

                $path = $field . '.' . $key;

                return is_array($value) ? self::failingField($value, $path) : $path;
            }
        }

        return $field;
    }

    /**
     * @param list<SeoOverrideDTO|array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    private function normalizeSeoOverrides(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            $normalized[] = $item instanceof SeoOverrideDTO
                ? $this->normalizeSerializableOutput($item->jsonSerialize(), 'seo_overrides')
                : $this->normalizeArrayRow($item, 'seo_overrides');
        }

        return $normalized;
    }

    /**
     * @param list<RedirectDTO|array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    private function normalizeRedirects(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            $normalized[] = $item instanceof RedirectDTO
                ? $this->normalizeSerializableOutput($item->jsonSerialize(), 'redirects')
                : $this->normalizeArrayRow($item, 'redirects');
        }

        return $normalized;
    }

    /**
     * @param 'seo_overrides'|'redirects' $section
     * @return array<string, mixed>
     */
    private function normalizeSerializableOutput(mixed $value, string $section): array
    {
        if (!is_array($value)) {
            throw SeoInvalidArgumentException::invalidValue($section, 'DTO serialization must return an array.');
        }

        return $this->normalizeArrayRow($value, $section);
    }

    /**
     * Refuses a key that the table does not have. Turns an entity ID into text, and the text of another ID or of a status into
     * an integer, as the importer needs them.
     *
     * @param 'seo_overrides'|'redirects' $section
     * @return array<string, mixed>
     */
    private function normalizeArrayRow(mixed $row, string $section): array
    {
        if (!is_array($row)) {
            throw SeoInvalidArgumentException::invalidValue($section, 'Expected a list of DTOs and arrays, ' . get_debug_type($row) . ' given.');
        }

        OptionNames::requireKnown($row, self::KEYS[$section], 'key');
        $normalized = [];
        foreach ($row as $key => $value) {
            if (is_int($value) && in_array($key, ['entity_id', 'target_entity_id'], true)) {
                $value = (string) $value;
            } elseif (is_string($value) && in_array($key, ['id', 'language_id', 'http_status'], true) && preg_match('/\A[1-9]\d{0,17}\z/', $value) === 1) {
                $value = (int) $value;
            }
            $normalized[(string) $key] = $value;
        }

        return $normalized;
    }
}
