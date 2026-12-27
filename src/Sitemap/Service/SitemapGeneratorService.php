<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\DTO\SitemapGenerationResultDTO;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\Mapper\SitemapCanonicalXmlWriter;

/** Generates sitemap and sitemap index XML from DTOs, and returns it with the entry count. */
final readonly class SitemapGeneratorService
{
    /**
     * @param array<mixed> $urls
     */
    public function generateUrlSitemap(array $urls): SitemapGenerationResultDTO
    {
        $validUrls = $this->validateUrls($urls);

        $xml = (new SitemapCanonicalXmlWriter())->renderUrlSet($validUrls);

        return new SitemapGenerationResultDTO($xml, count($validUrls), 'urlset');
    }

    /**
     * @param array<mixed> $entries
     */
    public function generateSitemapIndex(array $entries): SitemapGenerationResultDTO
    {
        $validEntries = $this->validateEntries($entries);

        $xml = (new SitemapCanonicalXmlWriter())->renderSharedIndex($validEntries);

        return new SitemapGenerationResultDTO($xml, count($validEntries), 'sitemapindex');
    }


    /**
     * @param array<mixed> $urls
     * @return list<SitemapUrlDTO>
     */
    private function validateUrls(array $urls): array
    {
        if ($urls === []) {
            throw SeoInvalidArgumentException::emptyField('urls');
        }

        $validUrls = [];
        foreach ($urls as $index => $url) {
            if (!$url instanceof SitemapUrlDTO) {
                throw SeoInvalidArgumentException::invalidValue("urls[{$index}]", 'must be a SitemapUrlDTO.');
            }

            $validUrls[] = $url;
        }

        return $validUrls;
    }

    /**
     * @param array<mixed> $entries
     * @return list<SitemapIndexEntryDTO>
     */
    private function validateEntries(array $entries): array
    {
        if ($entries === []) {
            throw SeoInvalidArgumentException::emptyField('entries');
        }

        $validEntries = [];
        foreach ($entries as $index => $entry) {
            if (!$entry instanceof SitemapIndexEntryDTO) {
                throw SeoInvalidArgumentException::invalidValue("entries[{$index}]", 'must be a SitemapIndexEntryDTO.');
            }

            $validEntries[] = $entry;
        }

        return $validEntries;
    }

}
