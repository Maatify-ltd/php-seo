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

    /**
     * Writes the code in its usual form, and removes the spaces around the URL.
     *
     * @throws SeoInvalidArgumentException when the code is not a language code or `x-default`, or the URL is not an absolute HTTP or HTTPS URL
     */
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

    /**
     * Writes a code in its usual form, such as `en-US` for `EN_us`. It does not check the code.
     * A text that is empty or holds only separators gives an empty string.
     */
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
