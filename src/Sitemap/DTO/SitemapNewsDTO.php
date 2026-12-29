<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The news article details of a sitemap page. */
final readonly class SitemapNewsDTO implements \JsonSerializable
{
    public string $publicationName;
    public string $publicationLanguage;
    public string $publicationDate;
    public string $title;
    public ?string $access;
    public ?string $genres;
    public ?string $keywords;
    public ?string $stockTickers;

    /**
     * Removes the spaces around the values. A blank optional value becomes null.
     *
     * @param string $publicationLanguage two or three letters without a country, such as `en`, or `zh-cn` or `zh-tw`
     * @param string $publicationDate `YYYY-MM-DD`, or a full date and time with a time zone. The format is not checked here.
     * @throws SeoInvalidArgumentException when a required value is blank, or the language has another form
     */
    public function __construct(
        string $publicationName,
        string $publicationLanguage,
        string $publicationDate,
        string $title,
        ?string $access = null,
        ?string $genres = null,
        ?string $keywords = null,
        ?string $stockTickers = null,
    ) {
        $normalizedPublicationName = trim($publicationName);
        if (BlankText::isBlank($normalizedPublicationName)) {
            throw SeoInvalidArgumentException::emptyField('publicationName');
        }

        $normalizedPublicationLanguage = strtolower(trim($publicationLanguage));
        if (BlankText::isBlank($normalizedPublicationLanguage)) {
            throw SeoInvalidArgumentException::emptyField('publicationLanguage');
        }
        if (preg_match('/\A(?:[a-z]{2,3}|zh-cn|zh-tw)\z/', $normalizedPublicationLanguage) !== 1) {
            throw SeoInvalidArgumentException::invalidValue('publicationLanguage', 'must be a language code of two or three letters without a country, such as en, or zh-cn or zh-tw.');
        }

        $normalizedPublicationDate = trim($publicationDate);
        if (BlankText::isBlank($normalizedPublicationDate)) {
            throw SeoInvalidArgumentException::emptyField('publicationDate');
        }

        $normalizedTitle = trim($title);
        if (BlankText::isBlank($normalizedTitle)) {
            throw SeoInvalidArgumentException::emptyField('title');
        }

        $this->publicationName = $normalizedPublicationName;
        $this->publicationLanguage = $normalizedPublicationLanguage;
        $this->publicationDate = $normalizedPublicationDate;
        $this->title = $normalizedTitle;
        $this->access = self::nullableNonEmptyString($access);
        $this->genres = self::nullableNonEmptyString($genres);
        $this->keywords = self::nullableNonEmptyString($keywords);
        $this->stockTickers = self::nullableNonEmptyString($stockTickers);
    }

    /**
     * @return array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}
     */
    public function jsonSerialize(): array
    {
        return [
            'publicationName' => $this->publicationName,
            'publicationLanguage' => $this->publicationLanguage,
            'publicationDate' => $this->publicationDate,
            'title' => $this->title,
            'access' => $this->access,
            'genres' => $this->genres,
            'keywords' => $this->keywords,
            'stockTickers' => $this->stockTickers,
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
