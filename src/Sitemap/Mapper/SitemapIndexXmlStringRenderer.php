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
     * @param array<mixed> $sitemaps At least one entry, because the Sitemap schema does not allow an empty `sitemapindex`.
     * @throws SeoInvalidArgumentException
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

    /** Returns the XML of one `<sitemap>` alone. For a file that search engines read, use renderIndex(). */
    public function renderEntry(mixed $sitemap): string
    {
        return (new SitemapCanonicalXmlWriter())->renderIndexEntry($this->toCanonicalEntry($sitemap));
    }

    /** @return mixed */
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
