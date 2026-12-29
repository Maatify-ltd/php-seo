<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A sitemap or sitemap index to check, with its optional location and size. */
final readonly class SitemapValidationDocumentDTO implements \JsonSerializable
{
    /**
     * @param string $type `urlset` or `sitemapindex`
     * @param list<SitemapUrlValidationInputDTO>|list<SitemapIndexEntryValidationInputDTO> $entries the entries of that type
     * @param ?SitemapValidationLocationDTO $location the address of the file. Null skips the checks of the site and directory.
     * @param ?int $uncompressedSizeBytes the size of the file before compression. Null skips the size check.
     * @throws SeoInvalidArgumentException When the type is unknown, an entry does not fit it, or the size is negative.
     */
    public function __construct(
        public string $type,
        public array $entries,
        public ?SitemapValidationLocationDTO $location = null,
        public ?int $uncompressedSizeBytes = null,
    ) {
        if (!in_array($this->type, ['urlset', 'sitemapindex'], true)) {
            throw SeoInvalidArgumentException::invalidValue('type', 'Expected urlset or sitemapindex.');
        }

        self::assertEntries($this->type, $this->entries);

        if ($this->uncompressedSizeBytes !== null && $this->uncompressedSizeBytes < 0) {
            throw SeoInvalidArgumentException::invalidValue('uncompressedSizeBytes', 'Expected null or a non-negative integer.');
        }
    }

    private static function assertEntries(string $type, mixed $entries): void
    {
        if (!is_array($entries) || !array_is_list($entries)) {
            throw SeoInvalidArgumentException::invalidValue('entries', 'Expected a list of homogeneous sitemap candidate entries.');
        }

        foreach ($entries as $index => $entry) {
            $validEntry = $type === 'urlset'
                ? $entry instanceof SitemapUrlValidationInputDTO
                : $entry instanceof SitemapIndexEntryValidationInputDTO;

            if (!$validEntry) {
                throw SeoInvalidArgumentException::invalidValue("entries.{$index}", 'Entry type does not match the document type.');
            }
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'type' => $this->type,
            'entries' => $this->entries,
            'location' => $this->location,
            'uncompressed_size_bytes' => $this->uncompressedSizeBytes,
        ];
    }
}
