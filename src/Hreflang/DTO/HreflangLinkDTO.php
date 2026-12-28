<?php

declare(strict_types=1);

namespace Maatify\Seo\Hreflang\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ReadableText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Mapper\HreflangTagNormalizer;

/** One language version of a page: its hreflang code, or `x-default`, and its URL. */
final readonly class HreflangLinkDTO implements \JsonSerializable
{
    public string $hreflang;
    public string $url;

    public function __construct(string $hreflang, string $url)
    {
        $normalizedHreflang = self::normalizeHreflang($hreflang);
        $normalizedUrl = BlankText::trimUrl($url);

        if ($normalizedHreflang === '') {
            throw SeoInvalidArgumentException::emptyField('hreflang');
        }

        if (!HreflangTagNormalizer::isStrictDomainCompatible($normalizedHreflang)) {
            throw SeoInvalidArgumentException::invalidValue('hreflang', '[' . ReadableText::from($hreflang) . '] must be a language code such as en, en-US, or x-default.');
        }

        if ($normalizedUrl === '') {
            throw SeoInvalidArgumentException::emptyField('url');
        }

        if (!HttpUrlValidator::isValid($normalizedUrl)) {
            throw SeoInvalidArgumentException::invalidUrl($normalizedUrl, field: 'url');
        }

        $this->hreflang = $normalizedHreflang;
        $this->url = $normalizedUrl;
    }

    public static function normalizeHreflang(string $hreflang): string
    {
        return HreflangTagNormalizer::normalize($hreflang);
    }

    /**
     * @return array{hreflang: string, url: string}
     */
    public function toArray(): array
    {
        return [
            'hreflang' => $this->hreflang,
            'url' => $this->url,
        ];
    }

    /**
     * @return array{hreflang: string, url: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
