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
     * @param array<mixed> $urls At least one entry, because the Sitemap schema does not allow an empty `urlset`.
     * @throws SeoInvalidArgumentException
     */
    public function renderUrlSet(array $urls): string
    {
        if ($urls === []) {
            throw SeoInvalidArgumentException::emptyField('urls');
        }

        return (new SitemapCanonicalXmlWriter())->renderUrlSet($urls);
    }

    /** Returns the XML of one `<url>` alone. For a file that search engines read, use renderUrlSet(). */
    public function renderUrlEntry(mixed $url): string
    {
        return (new SitemapCanonicalXmlWriter())->renderUrlEntry($url);
    }
}
