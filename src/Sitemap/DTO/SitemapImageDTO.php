<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\Mapper\SitemapUrlMapper;

/** An image of a sitemap page. */
final readonly class SitemapImageDTO implements \JsonSerializable
{
    public string $loc;
    public ?string $title;
    public ?string $caption;
    public ?string $geoLocation;
    public ?string $license;

    /**
     * Removes the spaces around the values. A blank optional value becomes null.
     *
     * @param string|null $geoLocation the place of the image as text, such as `Cairo, Egypt`
     * @param string|null $license the URL of the license
     * @throws SeoInvalidArgumentException when $loc is blank, or a URL is not an absolute HTTP or HTTPS URL with an ASCII host
     */
    public function __construct(
        string $loc,
        ?string $title = null,
        ?string $caption = null,
        ?string $geoLocation = null,
        ?string $license = null,
    ) {
        $normalizedLoc = BlankText::trimUrl($loc);
        if (BlankText::isBlank($normalizedLoc)) {
            throw SeoInvalidArgumentException::emptyField('loc');
        }
        SitemapUrlMapper::toSitemapUrl($normalizedLoc, 'loc');

        $normalizedLicense = $license === null || BlankText::isBlank($license) ? null : BlankText::trimUrl($license);
        if ($normalizedLicense !== null) {
            SitemapUrlMapper::toSitemapUrl($normalizedLicense, 'license');
        }

        $this->loc = $normalizedLoc;
        $this->title = self::nullableNonEmptyString($title);
        $this->caption = self::nullableNonEmptyString($caption);
        $this->geoLocation = self::nullableNonEmptyString($geoLocation);
        $this->license = $normalizedLicense;
    }

    /**
     * @return array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}
     */
    public function jsonSerialize(): array
    {
        return [
            'loc' => $this->loc,
            'title' => $this->title,
            'caption' => $this->caption,
            'geoLocation' => $this->geoLocation,
            'license' => $this->license,
        ];
    }

    private static function nullableNonEmptyString(?string $value): ?string
    {
        if ($value === null || BlankText::isBlank($value)) {
            return null;
        }

        return trim($value);
    }
}
