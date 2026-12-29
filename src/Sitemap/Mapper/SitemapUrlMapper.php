<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * Checks the URLs of a sitemap and encodes them for the XML.
 *
 * @internal
 */
final class SitemapUrlMapper
{
    private const PAGE_LOC_LIMIT = 2048;

    /** Google reads at most this many images of one page. */
    public const MAX_IMAGES = 1000;

    /**
     * Returns the URL as the Sitemaps protocol expects it: without spaces at its ends, and with the characters that
     * RFC 3986 does not allow percent-encoded.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid or its host is not ASCII
     */
    public static function toSitemapUrl(string $url, ?string $field = null): string
    {
        return HttpUrlEncoder::toRfc3986(BlankText::trimUrl($url), $field);
    }

    /**
     * Returns the address of a page or sitemap file. A part after `#` is not a page of its own, so it is rejected.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid, has a fragment, or its host is not ASCII
     */
    public static function toSitemapLoc(string $url, ?string $field = null): string
    {
        $loc = self::toSitemapUrl($url, $field);
        if (str_contains($loc, '#')) {
            throw SeoInvalidArgumentException::invalidUrl($url, 'a sitemap lists whole pages, so leave out the part from # on.', $field);
        }

        return $loc;
    }

    /**
     * Returns the address of a page, which the Sitemaps protocol limits to less than 2,048 characters.
     *
     * @throws SeoInvalidArgumentException when toSitemapLoc() rejects the URL, or the encoded URL is too long
     */
    public static function toSitemapPageLoc(string $url, ?string $field = null): string
    {
        $loc = self::toSitemapLoc($url, $field);
        if (strlen($loc) >= self::PAGE_LOC_LIMIT) {
            throw SeoInvalidArgumentException::invalidValue($field ?? 'loc', 'A page URL in a sitemap must have less than 2,048 characters.');
        }

        return $loc;
    }
}
