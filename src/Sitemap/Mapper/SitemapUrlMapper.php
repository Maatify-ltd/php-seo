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
}
