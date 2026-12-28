<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * Writes page and file URLs for outputs that allow only ASCII.
 *
 * @internal
 */
final class HttpUrlEncoder
{
    /**
     * Percent-encodes the non-ASCII characters of an absolute HTTP or HTTPS URL.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid or its host is not ASCII
     */
    public static function toAscii(string $url, ?string $field = null): string
    {
        if (!HttpUrlValidator::isValid($url)) {
            throw SeoInvalidArgumentException::invalidUrl($url, field: $field);
        }

        if (preg_match('#\A[^:]+://(?:[^/?\#@]*@)?+[^/?\#]*[^\x00-\x7F/?\#]#', $url) === 1) {
            throw SeoInvalidArgumentException::invalidUrl($url, 'a non-ASCII host must be given in its Punycode (xn--) form.', $field);
        }

        return self::encode('/[^\x00-\x7F]+/', $url);
    }

    /**
     * Percent-encodes every character that RFC 3986 does not allow, also a second `#`.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid or its host is not ASCII
     */
    public static function toRfc3986(string $url, ?string $field = null): string
    {
        $ascii = self::toAscii($url, $field);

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
     * Returns the URL as the `<url>` part of an HTTP Link header, where `>` would end it early.
     *
     * @throws SeoInvalidArgumentException when the URL is invalid or its host is not ASCII
     */
    public static function toLinkHeaderTarget(string $url): string
    {
        return '<' . self::encode('/[\x00-\x20\x7F<>"]+/', self::toAscii($url)) . '>';
    }

    private static function encode(string $pattern, string $url): string
    {
        return (string) preg_replace_callback(
            $pattern,
            static fn(array $matches): string => rawurlencode($matches[0]),
            $url,
        );
    }
}
