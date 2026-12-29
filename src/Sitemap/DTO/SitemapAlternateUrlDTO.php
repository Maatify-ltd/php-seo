<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Mapper\HreflangTagNormalizer;
use Maatify\Seo\Sitemap\Mapper\SitemapUrlMapper;

/** A language version of a sitemap page: its hreflang code and URL. */
final readonly class SitemapAlternateUrlDTO implements \JsonSerializable
{
    /**
     * The properties keep the values as given. jsonSerialize() and the XML have the clean form, such as `en-US` for `EN_us`.
     *
     * @throws SeoInvalidArgumentException when the code is not a language code or `x-default`, or the URL is not an absolute HTTP or HTTPS URL with
     *   an ASCII host
     */
    public function __construct(
        public string $hreflang,
        public string $url,
    ) {
        if (BlankText::isBlank($this->hreflang)) {
            throw SeoInvalidArgumentException::emptyField('hreflang');
        }
        if (!self::isValidHreflang($this->hreflang)) {
            throw SeoInvalidArgumentException::invalidValue('hreflang', 'must be a language code such as en, en-US, or x-default.');
        }
        if (BlankText::isBlank($this->url)) {
            throw SeoInvalidArgumentException::emptyField('url');
        }
        SitemapUrlMapper::toSitemapUrl($this->url, 'url');
    }

    /**
     * Returns the code in its usual form and the URL without the spaces around it. The properties keep both as given.
     *
     * @return array{hreflang: string, url: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'hreflang' => HreflangTagNormalizer::normalize($this->hreflang),
            'url' => BlankText::trimUrl($this->url),
        ];
    }

    private static function isValidHreflang(string $hreflang): bool
    {
        return HreflangTagNormalizer::isStrictDomainCompatible($hreflang);
    }
}
