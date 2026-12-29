<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\Mapper\SitemapUrlMapper;

/** One page of a sitemap, with its optional images, videos, news, and language versions. */
final readonly class SitemapUrlDTO implements \JsonSerializable
{
    public ?string $lastmod;

    /** @var list<SitemapAlternateUrlDTO> */
    public array $alternates;

    /** @var list<SitemapImageDTO> */
    public array $images;

    /** @var list<SitemapVideoDTO> */
    public array $videos;

    /** @var list<SitemapNewsDTO> */
    public array $news;

    /**
     * @param string $loc the absolute URL of the page, with an ASCII host and without a part from `#` on, shorter than 2,048 characters once encoded
     * @param string|null $lastmod a date that isValidLastmod() accepts. A blank text means null.
     * @param string|null $changefreq one of allowedChangefreqValues(); a blank text is refused
     * @param float|null $priority from 0.0 to 1.0
     * @param array<mixed> $alternates only SitemapAlternateUrlDTO objects
     * @param array<mixed> $images only SitemapImageDTO objects, at most 1,000
     * @param array<mixed> $videos only SitemapVideoDTO objects
     * @param array<mixed> $news only SitemapNewsDTO objects
     * @throws SeoInvalidArgumentException when a value breaks these rules
     */
    public function __construct(
        public string $loc,
        ?string $lastmod = null,
        public ?string $changefreq = null,
        public ?float $priority = null,
        array $alternates = [],
        array $images = [],
        array $videos = [],
        array $news = [],
    ) {
        if (BlankText::isBlank($this->loc)) {
            throw SeoInvalidArgumentException::emptyField('loc');
        }
        SitemapUrlMapper::toSitemapPageLoc($this->loc, 'loc');
        // An empty date from a form or a database column is a missing one.
        $this->lastmod = $lastmod === null || BlankText::isBlank($lastmod) ? null : $lastmod;
        if ($this->lastmod !== null && !self::isValidLastmod($this->lastmod)) {
            throw SeoInvalidArgumentException::invalidValue('lastmod', 'must be YYYY-MM-DD or a full date and time with a time zone.');
        }
        if ($this->changefreq !== null && !in_array($this->changefreq, self::allowedChangefreqValues(), true)) {
            throw SeoInvalidArgumentException::invalidValue('changefreq', 'must be always, hourly, daily, weekly, monthly, yearly, or never.');
        }
        if ($this->priority !== null && (!is_finite($this->priority) || $this->priority < 0.0 || $this->priority > 1.0)) {
            throw SeoInvalidArgumentException::invalidValue('priority', 'must be from 0.0 to 1.0.');
        }

        $validAlternates = [];
        foreach ($alternates as $alternate) {
            if (!$alternate instanceof SitemapAlternateUrlDTO) {
                throw SeoInvalidArgumentException::invalidValue('alternates', 'must contain only SitemapAlternateUrlDTO objects.');
            }

            $validAlternates[] = $alternate;
        }

        $this->alternates = $validAlternates;

        if (count($images) > SitemapUrlMapper::MAX_IMAGES) {
            throw SeoInvalidArgumentException::invalidValue('images', 'must have at most 1,000 images for one page.');
        }

        $validImages = [];
        foreach ($images as $image) {
            if (!$image instanceof SitemapImageDTO) {
                throw SeoInvalidArgumentException::invalidValue('images', 'must contain only SitemapImageDTO objects.');
            }

            $validImages[] = $image;
        }

        $this->images = $validImages;

        $validVideos = [];
        foreach ($videos as $video) {
            if (!$video instanceof SitemapVideoDTO) {
                throw SeoInvalidArgumentException::invalidValue('videos', 'must contain only SitemapVideoDTO objects.');
            }

            $validVideos[] = $video;
        }

        $this->videos = $validVideos;

        $validNews = [];
        foreach ($news as $newsEntry) {
            if (!$newsEntry instanceof SitemapNewsDTO) {
                throw SeoInvalidArgumentException::invalidValue('news', 'must contain only SitemapNewsDTO objects.');
            }

            $validNews[] = $newsEntry;
        }

        $this->news = $validNews;
    }

    /**
     * Whether a date is `YYYY-MM-DD`, or a full date and time with seconds and a time zone, such as `2026-01-31T09:00:00+02:00`, and exists in the
     * calendar.
     * The spaces around it are ignored. A shorter form, such as `2026-01`, is not accepted.
     */
    public static function isValidLastmod(string $lastmod): bool
    {
        $value = trim($lastmod);
        if ($value === '') {
            return false;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
            $parts = explode('-', $value);

            return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
        }

        if (preg_match('/\A(\d{4}-\d{2}-\d{2})T(\d{2}):(\d{2}):(\d{2})(?:\.(\d+))?(Z|[+-]\d{2}:\d{2})\z/', $value, $matches) !== 1) {
            return false;
        }

        $dateParts = explode('-', $matches[1]);
        if (!checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0])) {
            return false;
        }

        $timezoneToken = (string) $matches[6];
        if (!self::isValidTimezone($timezoneToken)) {
            return false;
        }
        $timezone = $timezoneToken === 'Z' ? '+00:00' : $timezoneToken;
        $parsed = \DateTimeImmutable::createFromFormat(
            '!Y-m-d\\TH:i:sP',
            $matches[1] . 'T' . $matches[2] . ':' . $matches[3] . ':' . $matches[4] . $timezone,
        );
        $errors = \DateTimeImmutable::getLastErrors();

        return $parsed instanceof \DateTimeImmutable
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
    }

    /**
     * @return list<string>
     */
    public static function allowedChangefreqValues(): array
    {
        return ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'];
    }

    private static function isValidTimezone(string $timezone): bool
    {
        if ($timezone === 'Z') {
            return true;
        }

        if (preg_match('/\A[+-](\d{2}):(\d{2})\z/', $timezone, $matches) !== 1) {
            return false;
        }

        // XML Schema limits a time zone offset to 14:00.
        return ((int) $matches[1] <= 13 && (int) $matches[2] <= 59) || ($matches[1] === '14' && $matches[2] === '00');
    }

    /**
     * Returns the values without the spaces around them. The `loc` and `lastmod` properties keep theirs.
     *
     * @return array{loc: string, lastmod: ?string, changefreq: ?string, priority: ?float, alternates: list<array{hreflang: string, url: string}>, images: list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>, videos: list<array{thumbnailLoc: string, title: string, description: string, contentLoc: ?string, playerLoc: ?string, duration: ?int, publicationDate: ?string, expirationDate: ?string, rating: ?float, viewCount: ?int, familyFriendly: ?bool, countries: list<string>, countryRelationship: string, platforms: list<string>, platformRelationship: string, requiresSubscription: ?bool, uploader: ?string, uploaderInfo: ?string, live: ?bool, tags: list<string>}>, news: list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>}
     */
    public function jsonSerialize(): array
    {
        $alternates = [];
        foreach ($this->alternates as $alternate) {
            $alternates[] = $alternate->jsonSerialize();
        }
        $images = [];
        foreach ($this->images as $image) {
            $images[] = $image->jsonSerialize();
        }
        $videos = [];
        foreach ($this->videos as $video) {
            $videos[] = $video->jsonSerialize();
        }
        $news = [];
        foreach ($this->news as $newsEntry) {
            $news[] = $newsEntry->jsonSerialize();
        }

        return [
            'loc' => BlankText::trimUrl($this->loc),
            'lastmod' => $this->lastmod === null ? null : trim($this->lastmod),
            'changefreq' => $this->changefreq,
            'priority' => $this->priority,
            'alternates' => $alternates,
            'images' => $images,
            'videos' => $videos,
            'news' => $news,
        ];
    }
}
