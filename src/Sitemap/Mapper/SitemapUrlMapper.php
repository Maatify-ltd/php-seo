<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** @internal */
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
        $ascii = HttpUrlEncoder::toAscii(BlankText::trimUrl($url), $field);

        // Square brackets are allowed only around an IPv6 host, which the first group keeps.
        $encoded = (string) preg_replace_callback(
            '~(\A[^:]+://[^/?#]*)|[\x00-\x20\x7F"<>\\\\^`{|}\[\]]|%(?![0-9A-Fa-f]{2})~',
            static fn(array $matches): string => isset($matches[1]) ? $matches[0] : rawurlencode($matches[0]),
            $ascii,
        );
        $parts = explode('#', $encoded, 2);

        return $parts[0] . (isset($parts[1]) ? '#' . str_replace('#', '%23', $parts[1]) : '');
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
