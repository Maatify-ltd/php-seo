<?php

declare(strict_types=1);

namespace Maatify\Seo\MetadataTransfer\DTO;

/** An export of SEO overrides and redirects, with its schema version and date. */
final readonly class SeoMetadataExportDTO implements \JsonSerializable
{
    /** The version of the export format. The importer accepts only this one. */
    public const SCHEMA_VERSION = '2.0';

    /**
     * @param string $exportedAt an ISO 8601 time; the exporter writes it in UTC
     * @param list<array<string, mixed>> $seoOverrides rows with the column names of the table as keys
     * @param list<array<string, mixed>> $redirects rows with the column names of the table as keys
     */
    public function __construct(
        public string $schemaVersion,
        public string $exportedAt,
        public array $seoOverrides = [],
        public array $redirects = [],
    ) {}

    /** @return array{schema_version:string, exported_at:string, data:array{seo_overrides:list<array<string, mixed>>, redirects:list<array<string, mixed>>}} */
    public function toArray(): array
    {
        return $this->jsonSerialize();
    }

    /** @return array{schema_version:string, exported_at:string, data:array{seo_overrides:list<array<string, mixed>>, redirects:list<array<string, mixed>>}} */
    public function jsonSerialize(): array
    {
        return [
            'schema_version' => $this->schemaVersion,
            'exported_at' => $this->exportedAt,
            'data' => [
                'seo_overrides' => $this->seoOverrides,
                'redirects' => $this->redirects,
            ],
        ];
    }
}
