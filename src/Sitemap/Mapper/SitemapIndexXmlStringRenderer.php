<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;

/** Renders the XML of a sitemap index, which lists your sitemap files. */
final readonly class SitemapIndexXmlStringRenderer
{
    /**
     * Returns the XML of a whole sitemap index file.
     *
     * @param array<mixed> $sitemaps SitemapIndexEntryDTO objects, or arrays with `loc` and `lastmod`. At least one entry, because the Sitemap schema
     *   does not allow an empty `sitemapindex`.
     * @throws SeoInvalidArgumentException When the list is empty, an entry has an unknown key or a wrong value, or the file has more than 50,000
     *   entries or 50 MB.
     */
    public function renderIndex(array $sitemaps): string
    {
        if ($sitemaps === []) {
            throw SeoInvalidArgumentException::emptyField('sitemaps');
        }

        $canonicalEntries = [];
        foreach ($sitemaps as $sitemap) {
            $canonicalEntries[] = $this->toCanonicalEntry($sitemap);
        }

        return (new SitemapCanonicalXmlWriter())->renderIndex($canonicalEntries);
    }

    /**
     * Returns the XML of one `<sitemap>` alone, as a document with an XML declaration. For a file that search engines read, use renderIndex().
     *
     * @param mixed $sitemap a SitemapIndexEntryDTO, or an array with `loc` and `lastmod`
     * @throws SeoInvalidArgumentException when it is something else, or holds an unknown key or a wrong value
     */
    public function renderEntry(mixed $sitemap): string
    {
        return (new SitemapCanonicalXmlWriter())->renderIndexEntry($this->toCanonicalEntry($sitemap));
    }

    /** Turns a DTO into the array form, so that the writer has one kind of entry. Another value stays as given, and the writer checks it. */
    private function toCanonicalEntry(mixed $sitemap): mixed
    {
        if (!$sitemap instanceof SitemapIndexEntryDTO) {
            return $sitemap;
        }

        return [
            'loc' => $sitemap->loc,
            'lastmod' => $sitemap->lastmod,
        ];
    }
}
