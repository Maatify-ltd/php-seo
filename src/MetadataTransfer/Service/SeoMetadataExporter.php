<?php

declare(strict_types=1);

namespace Maatify\Seo\MetadataTransfer\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\MetadataTransfer\DTO\SeoMetadataExportDTO;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;

/** Exports SEO overrides and redirects as data or JSON. It does not read the database, so pass the records to it. */
final class SeoMetadataExporter
{
    /**
     * Puts both kinds of records in one export. Accepts the DTOs of the query services, or arrays with the same keys.
     *
     * @param list<SeoOverrideDTO|array<string, mixed>> $seoOverrides
     * @param list<RedirectDTO|array<string, mixed>> $redirects
     */
    public function export(array $seoOverrides = [], array $redirects = []): SeoMetadataExportDTO
    {
        return new SeoMetadataExportDTO(
            SeoMetadataExportDTO::SCHEMA_VERSION,
            gmdate('c'),
            $this->normalizeSeoOverrides($seoOverrides),
            $this->normalizeRedirects($redirects),
        );
    }

    /** @param list<SeoOverrideDTO|array<string, mixed>> $seoOverrides */
    public function exportSeoOverrides(array $seoOverrides): SeoMetadataExportDTO
    {
        return $this->export($seoOverrides);
    }

    /** @param list<RedirectDTO|array<string, mixed>> $redirects */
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

    /** @return array<string, mixed> */
    private function normalizeSerializableOutput(mixed $value, string $section): array
    {
        if (!is_array($value)) {
            throw SeoInvalidArgumentException::invalidValue($section, 'DTO serialization must return an array.');
        }

        return $this->normalizeArrayRow($value, $section);
    }

    /** @return array<string, mixed> */
    private function normalizeArrayRow(mixed $row, string $section): array
    {
        if (!is_array($row)) {
            throw SeoInvalidArgumentException::invalidValue($section, 'Expected a list of DTOs and arrays, ' . get_debug_type($row) . ' given.');
        }

        $normalized = [];
        foreach ($row as $key => $value) {
            if (!is_string($key)) {
                throw SeoInvalidArgumentException::invalidValue($section, 'Export rows must use string keys.');
            }
            $normalized[$key] = $value;
        }

        return $normalized;
    }
}
