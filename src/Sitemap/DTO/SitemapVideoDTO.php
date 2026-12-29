<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\CharacterCounter;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\Mapper\SitemapUrlMapper;

/** A video of a sitemap page. */
final readonly class SitemapVideoDTO implements \JsonSerializable
{
    public string $thumbnailLoc;
    public string $title;
    public string $description;
    public ?string $contentLoc;
    public ?string $playerLoc;
    public ?int $duration;
    public ?string $publicationDate;
    public ?string $expirationDate;
    public ?float $rating;
    public ?int $viewCount;
    public ?bool $familyFriendly;
    /** @var list<string> */
    public array $countries;
    public string $countryRelationship;
    /** @var list<string> */
    public array $platforms;
    public string $platformRelationship;
    public ?bool $requiresSubscription;
    public ?string $uploader;
    public ?string $uploaderInfo;
    public ?bool $live;
    /** @var list<string> */
    public array $tags;

    /**
     * Needs $contentLoc, the URL of the video file, or $playerLoc, the URL of its player. A blank optional text becomes null.
     *
     * @param string $description at most 2,048 characters
     * @param int|null $duration seconds, from 1 to 28800, which is 8 hours
     * @param string|null $publicationDate `YYYY-MM-DD`, or a full date and time with a time zone, without a fraction of a second
     * @param string|null $expirationDate in the same format, the date after which Google Search no longer shows the video
     * @param float|null $rating from 0.0 to 5.0
     * @param int|null $viewCount from 0 up
     * @param array<mixed> $countries ISO 3166 two-letter codes, used with $countryRelationship as `restriction`
     * @param string $countryRelationship `allow` or `deny` for $countries
     * @param array<mixed> $platforms `web`, `mobile`, or `tv`, used with $platformRelationship as `platform`
     * @param string $platformRelationship `allow` or `deny` for $platforms
     * @param string|null $uploader at most 255 characters
     * @param string|null $uploaderInfo a page about the uploader, on the same domain as the parent URL, which is not checked; it needs $uploader
     * @param array<mixed> $tags at most 32 strings
     * @throws SeoInvalidArgumentException when a value breaks these rules, or a URL is not an absolute HTTP or HTTPS URL with an ASCII host
     */
    public function __construct(
        string $thumbnailLoc,
        string $title,
        string $description,
        ?string $contentLoc = null,
        ?string $playerLoc = null,
        ?int $duration = null,
        ?string $publicationDate = null,
        ?string $expirationDate = null,
        ?float $rating = null,
        ?int $viewCount = null,
        ?bool $familyFriendly = null,
        array $countries = [],
        string $countryRelationship = 'allow',
        array $platforms = [],
        string $platformRelationship = 'allow',
        ?bool $requiresSubscription = null,
        ?string $uploader = null,
        ?string $uploaderInfo = null,
        ?bool $live = null,
        array $tags = [],
    ) {
        $normalizedThumbnailLoc = BlankText::trimUrl($thumbnailLoc);
        if (BlankText::isBlank($normalizedThumbnailLoc)) {
            throw SeoInvalidArgumentException::emptyField('thumbnailLoc');
        }
        SitemapUrlMapper::toSitemapUrl($normalizedThumbnailLoc, 'thumbnailLoc');

        $normalizedTitle = trim($title);
        if (BlankText::isBlank($normalizedTitle)) {
            throw SeoInvalidArgumentException::emptyField('title');
        }

        $normalizedDescription = trim($description);
        if (BlankText::isBlank($normalizedDescription)) {
            throw SeoInvalidArgumentException::emptyField('description');
        }
        if (CharacterCounter::count($normalizedDescription) > 2048) {
            throw SeoInvalidArgumentException::invalidValue('description', 'must be at most 2,048 characters.');
        }

        $normalizedContentLoc = self::nullableUrl($contentLoc);
        if ($normalizedContentLoc !== null) {
            SitemapUrlMapper::toSitemapUrl($normalizedContentLoc, 'contentLoc');
        }

        $normalizedPlayerLoc = self::nullableUrl($playerLoc);
        if ($normalizedPlayerLoc !== null) {
            SitemapUrlMapper::toSitemapUrl($normalizedPlayerLoc, 'playerLoc');
        }

        if ($normalizedContentLoc === null && $normalizedPlayerLoc === null) {
            throw SeoInvalidArgumentException::missingVideoUrl();
        }

        if ($duration !== null && ($duration < 1 || $duration > 28800)) {
            throw SeoInvalidArgumentException::invalidValue('duration', 'must be from 1 to 28800 seconds, which is 8 hours.');
        }

        $normalizedPublicationDate = self::nullableNonEmptyString($publicationDate);
        if ($normalizedPublicationDate !== null && !self::isValidPublicationDate($normalizedPublicationDate)) {
            throw SeoInvalidArgumentException::invalidValue('publicationDate', 'must be YYYY-MM-DD or a full date and time with a time zone.');
        }

        $normalizedExpirationDate = self::nullableNonEmptyString($expirationDate);
        if ($normalizedExpirationDate !== null && !self::isValidPublicationDate($normalizedExpirationDate)) {
            throw SeoInvalidArgumentException::invalidValue('expirationDate', 'must be YYYY-MM-DD or a full date and time with a time zone.');
        }

        if ($rating !== null && !($rating >= 0.0 && $rating <= 5.0)) {
            throw SeoInvalidArgumentException::invalidValue('rating', 'must be from 0.0 to 5.0.');
        }

        if ($viewCount !== null && $viewCount < 0) {
            throw SeoInvalidArgumentException::invalidValue('viewCount', 'must not be negative.');
        }

        $normalizedCountries = array_map(strtoupper(...), self::strings($countries, 'countries'));
        if (preg_grep('/\A[A-Z]{2}\z/', $normalizedCountries, PREG_GREP_INVERT) !== []) {
            throw SeoInvalidArgumentException::invalidValue('countries', 'must contain ISO 3166 two-letter country codes.');
        }

        $normalizedPlatforms = array_map(strtolower(...), self::strings($platforms, 'platforms'));
        if (array_diff($normalizedPlatforms, ['web', 'mobile', 'tv']) !== []) {
            throw SeoInvalidArgumentException::invalidValue('platforms', 'must contain only web, mobile, or tv.');
        }

        foreach (['countryRelationship' => $countryRelationship, 'platformRelationship' => $platformRelationship] as $field => $relationship) {
            if ($relationship !== 'allow' && $relationship !== 'deny') {
                throw SeoInvalidArgumentException::invalidValue($field, 'must be allow or deny.');
            }
        }

        $normalizedUploader = self::nullableNonEmptyString($uploader);
        if ($normalizedUploader !== null && preg_match('/\A.{0,255}\z/us', $normalizedUploader) === 0) {
            throw SeoInvalidArgumentException::invalidValue('uploader', 'must be at most 255 characters.');
        }

        $normalizedUploaderInfo = self::nullableUrl($uploaderInfo);
        if ($normalizedUploaderInfo !== null) {
            if ($normalizedUploader === null) {
                throw SeoInvalidArgumentException::invalidValue('uploaderInfo', 'needs an uploader name.');
            }
            SitemapUrlMapper::toSitemapUrl($normalizedUploaderInfo, 'uploaderInfo');
        }

        $normalizedTags = self::strings($tags, 'tags');
        if (count($normalizedTags) > 32) {
            throw SeoInvalidArgumentException::invalidValue('tags', 'must contain at most 32 tags.');
        }

        $this->thumbnailLoc = $normalizedThumbnailLoc;
        $this->title = $normalizedTitle;
        $this->description = $normalizedDescription;
        $this->contentLoc = $normalizedContentLoc;
        $this->playerLoc = $normalizedPlayerLoc;
        $this->duration = $duration;
        $this->publicationDate = $normalizedPublicationDate;
        $this->expirationDate = $normalizedExpirationDate;
        $this->rating = $rating;
        $this->viewCount = $viewCount;
        $this->familyFriendly = $familyFriendly;
        $this->countries = $normalizedCountries;
        $this->countryRelationship = $countryRelationship;
        $this->platforms = $normalizedPlatforms;
        $this->platformRelationship = $platformRelationship;
        $this->requiresSubscription = $requiresSubscription;
        $this->uploader = $normalizedUploader;
        $this->uploaderInfo = $normalizedUploaderInfo;
        $this->live = $live;
        $this->tags = $normalizedTags;
    }

    /**
     * @return array{thumbnailLoc: string, title: string, description: string, contentLoc: ?string, playerLoc: ?string, duration: ?int, publicationDate: ?string, expirationDate: ?string, rating: ?float, viewCount: ?int, familyFriendly: ?bool, countries: list<string>, countryRelationship: string, platforms: list<string>, platformRelationship: string, requiresSubscription: ?bool, uploader: ?string, uploaderInfo: ?string, live: ?bool, tags: list<string>}
     */
    public function jsonSerialize(): array
    {
        return [
            'thumbnailLoc' => $this->thumbnailLoc,
            'title' => $this->title,
            'description' => $this->description,
            'contentLoc' => $this->contentLoc,
            'playerLoc' => $this->playerLoc,
            'duration' => $this->duration,
            'publicationDate' => $this->publicationDate,
            'expirationDate' => $this->expirationDate,
            'rating' => $this->rating,
            'viewCount' => $this->viewCount,
            'familyFriendly' => $this->familyFriendly,
            'countries' => $this->countries,
            'countryRelationship' => $this->countryRelationship,
            'platforms' => $this->platforms,
            'platformRelationship' => $this->platformRelationship,
            'requiresSubscription' => $this->requiresSubscription,
            'uploader' => $this->uploader,
            'uploaderInfo' => $this->uploaderInfo,
            'live' => $this->live,
            'tags' => $this->tags,
        ];
    }

    /**
     * @param array<mixed> $values
     * @return list<string>
     */
    private static function strings(array $values, string $field): array
    {
        $strings = [];
        foreach ($values as $value) {
            if (!is_string($value) || BlankText::isBlank($value)) {
                throw SeoInvalidArgumentException::invalidValue($field, 'must contain only non-empty strings.');
            }
            $strings[] = trim($value);
        }

        return $strings;
    }

    private static function nullableUrl(?string $value): ?string
    {
        return $value === null || BlankText::isBlank($value) ? null : BlankText::trimUrl($value);
    }

    private static function nullableNonEmptyString(?string $value): ?string
    {
        if ($value === null || BlankText::isBlank($value)) {
            return null;
        }

        return trim($value);
    }

    /** Accepts the same dates as `lastmod`, but without a fraction of a second. */
    private static function isValidPublicationDate(string $value): bool
    {
        return preg_match('/\.\d+(?:Z|[+-]\d{2}:\d{2})\z/', $value) !== 1
            && SitemapUrlDTO::isValidLastmod($value);
    }
}
