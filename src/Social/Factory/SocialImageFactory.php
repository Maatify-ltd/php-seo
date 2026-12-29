<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\Factory;

use Maatify\Seo\Social\ValueObject\SocialImage;

/**
 * Creates social images from a URL, with the size and alt text that you pass. The file is not read, so its type and size are not checked.
 *
 * Every method throws SeoInvalidArgumentException for a URL that is not blank and not an absolute HTTP or HTTPS URL,
 * and for a width or height below 1.
 */
final class SocialImageFactory
{
    private function __construct() {}

    public static function fromUrl(string $url): SocialImage
    {
        return new SocialImage($url);
    }

    public static function fromUrlWithAlt(string $url, string $alt): SocialImage
    {
        return new SocialImage($url, alt: $alt);
    }

    /** Creates an image with a URL and an optional alt text. It does not check the size that the network needs. */
    public static function openGraph(string $url, ?string $alt = null): SocialImage
    {
        return new SocialImage($url, alt: $alt);
    }

    /** Creates an image with a URL and an optional alt text. It does not check the size that the network needs. */
    public static function twitterLargeImage(string $url, ?string $alt = null): SocialImage
    {
        return new SocialImage($url, alt: $alt);
    }

    public static function jpeg(string $url, int $width, int $height, ?string $alt = null): SocialImage
    {
        return self::typedImage($url, 'image/jpeg', $width, $height, $alt);
    }

    public static function png(string $url, int $width, int $height, ?string $alt = null): SocialImage
    {
        return self::typedImage($url, 'image/png', $width, $height, $alt);
    }

    public static function webp(string $url, int $width, int $height, ?string $alt = null): SocialImage
    {
        return self::typedImage($url, 'image/webp', $width, $height, $alt);
    }

    /** Creates an image whose type is not known, with its size in pixels. */
    public static function withDimensions(string $url, int $width, int $height, ?string $alt = null): SocialImage
    {
        return new SocialImage($url, width: $width, height: $height, alt: $alt);
    }

    /** Creates an image that has another URL for HTTPS pages. */
    public static function withSecureUrl(string $url, string $secureUrl, ?string $alt = null): SocialImage
    {
        return new SocialImage($url, $secureUrl, alt: $alt);
    }

    private static function typedImage(string $url, string $type, int $width, int $height, ?string $alt): SocialImage
    {
        return new SocialImage($url, null, $type, $width, $height, $alt);
    }
}
