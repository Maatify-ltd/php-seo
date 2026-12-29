<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** Renders the XML of a sitemap from SitemapUrlDTO objects or arrays. */
final readonly class SitemapXmlStringRenderer
{
    /**
     * Returns the XML of a whole sitemap file.
     *
     * @param array<mixed> $urls SitemapUrlDTO objects, or arrays with the names of its properties as keys. At least one entry, because the Sitemap
     *   schema does not allow an empty `urlset`.
     * @throws SeoInvalidArgumentException When the list is empty, an entry has an unknown key or a wrong value, or the file has more than 50,000
     *   entries or 50 MB.
     */
    public function renderUrlSet(array $urls): string
    {
        if ($urls === []) {
            throw SeoInvalidArgumentException::emptyField('urls');
        }

        return (new SitemapCanonicalXmlWriter())->renderUrlSet($urls);
    }

    /**
     * Returns the XML of one `<url>` alone, as a document with an XML declaration. For a file that search engines read, use renderUrlSet().
     *
     * @param mixed $url a SitemapUrlDTO, or an array with the names of its properties as keys
     * @throws SeoInvalidArgumentException when it is something else, or holds an unknown key or a wrong value
     */
    public function renderUrlEntry(mixed $url): string
    {
        return (new SitemapCanonicalXmlWriter())->renderUrlEntry($url);
    }
}
