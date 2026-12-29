<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\Mapper;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\OptionNames;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Mapper\HreflangTagNormalizer;
use Maatify\Seo\Sitemap\DTO\SitemapAlternateUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapImageDTO;
use Maatify\Seo\Sitemap\DTO\SitemapIndexEntryDTO;
use Maatify\Seo\Sitemap\DTO\SitemapNewsDTO;
use Maatify\Seo\Sitemap\DTO\SitemapUrlDTO;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;
use XMLWriter;

/**
 * Writes the XML of every sitemap and sitemap index of the package, and refuses a file above the limits of the protocol.
 *
 * @internal
 */
final class SitemapCanonicalXmlWriter
{
    /** The most entries of one file in the Sitemaps protocol, for a URL set and for an index. */
    private const MAX_ENTRIES = 50000;
    /** The largest file in the protocol, 50 MB before compression. */
    private const MAX_BYTES = 52428800;

    /**
     * Writes a sitemap from SitemapUrlDTO objects, or arrays with the names of its properties as keys.
     * An empty list gives an empty `urlset`, so the caller must refuse it.
     *
     * @param array<mixed> $urls
     * @throws SeoInvalidArgumentException with the position of the wrong entry, or for a file above the limits
     */
    public function renderUrlSet(array $urls): string
    {
        self::requireEntryLimit($urls, 'urls', 'Split them, for example with array_chunk($urls, 50000), and list the files in a sitemap index.');

        $writer = $this->createWriter();
        $writer->startElement('urlset');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        if (self::anyEntryHas($urls, 'alternates')) {
            $writer->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        }
        if (self::anyEntryHas($urls, 'images')) {
            $writer->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
        }
        if (self::anyEntryHas($urls, 'videos')) {
            $writer->writeAttribute('xmlns:video', 'http://www.google.com/schemas/sitemap-video/1.1');
        }
        if (self::anyEntryHas($urls, 'news')) {
            $writer->writeAttribute('xmlns:news', 'http://www.google.com/schemas/sitemap-news/0.9');
        }

        // One entry at a time, because the normal form of 50,000 entries with alternates needs much memory.
        foreach ($urls as $index => $url) {
            try {
                $this->writeUrlEntry($writer, $this->normalizeUrlEntry($url), false);
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("urls[{$index}]", $exception);
            }
        }

        $writer->endElement();
        $writer->endDocument();

        return self::requireByteLimit($this->flushWriter($writer));
    }

    /**
     * @param array<mixed> $urls
     * @param 'alternates'|'images'|'videos'|'news' $key
     */
    private static function anyEntryHas(array $urls, string $key): bool
    {
        foreach ($urls as $url) {
            $value = $url instanceof SitemapUrlDTO ? $url->{$key} : (is_array($url) ? $url[$key] ?? [] : []);
            if ($value !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Writes one `<url>` as its own document, with the namespaces that it needs. It takes the same entry as renderUrlSet().
     *
     * @throws SeoInvalidArgumentException when the entry has another type, an unknown key, or a wrong value
     */
    public function renderUrlEntry(mixed $url): string
    {
        $writer = $this->createWriter();
        $this->writeUrlEntry($writer, $this->normalizeUrlEntry($url), true);
        $writer->endDocument();

        return $this->flushWriter($writer);
    }

    /**
     * Writes a sitemap index from arrays with `loc` and `lastmod`.
     * An empty list gives an empty `sitemapindex`, so the caller must refuse it.
     *
     * @param array<mixed> $entries
     * @throws SeoInvalidArgumentException with the position of the wrong entry, or for a file above the limits
     */
    public function renderIndex(array $entries): string
    {
        $normalized = [];
        foreach ($entries as $index => $entry) {
            try {
                $normalized[] = $this->normalizeIndexEntry($entry);
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("sitemaps[{$index}]", $exception);
            }
        }

        return $this->renderNormalizedIndex($normalized);
    }

    /**
     * Writes one `<sitemap>` as its own document. It takes only an array with `loc` and `lastmod`.
     *
     * @throws SeoInvalidArgumentException when the entry has another type, an unknown key, or a wrong value
     */
    public function renderIndexEntry(mixed $entry): string
    {
        return $this->renderNormalizedIndexEntry($this->normalizeIndexEntry($entry));
    }

    /**
     * Does the same as renderIndex(), but from DTOs.
     *
     * @param list<SitemapIndexEntryDTO> $entries
     * @throws SeoInvalidArgumentException with the position of the wrong entry, or for a file above the limits
     */
    public function renderSharedIndex(array $entries): string
    {
        $normalized = [];
        foreach ($entries as $index => $entry) {
            try {
                $normalized[] = $this->normalizeSharedIndexEntry($entry);
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("sitemaps[{$index}]", $exception);
            }
        }

        return $this->renderNormalizedIndex($normalized);
    }

    /**
     * @param list<array{loc: string, lastmod: ?string}> $entries
     */
    private function renderNormalizedIndex(array $entries): string
    {
        self::requireEntryLimit($entries, 'sitemaps', 'Write another index file.');

        $writer = $this->createWriter();
        $writer->startElement('sitemapindex');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        foreach ($entries as $index => $entry) {
            try {
                $this->writeIndexEntry($writer, $entry);
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("sitemaps[{$index}]", $exception);
            }
        }

        $writer->endElement();
        $writer->endDocument();

        return self::requireByteLimit($this->flushWriter($writer));
    }

    /**
     * @param array{loc: string, lastmod: ?string} $entry
     */
    private function renderNormalizedIndexEntry(array $entry): string
    {
        $writer = $this->createWriter();
        $this->writeIndexEntry($writer, $entry);
        $writer->endDocument();

        return $this->flushWriter($writer);
    }

    /**
     * @return array{loc: string, lastmod: ?string}
     */
    private function normalizeIndexEntry(mixed $sitemap): array
    {
        if (!is_array($sitemap) || array_is_list($sitemap)) {
            throw SeoInvalidArgumentException::invalidValue('sitemap', 'must be an associative array.');
        }

        OptionNames::requireKnown($sitemap, ['loc', 'lastmod'], 'key');
        $normalizedLoc = SitemapUrlMapper::toSitemapLoc(trim($this->requiredArrayString($sitemap, 'loc')), 'loc');

        return [
            'loc' => $normalizedLoc,
            'lastmod' => $this->nullableIndexArrayString($sitemap, 'lastmod'),
        ];
    }

    /**
     * @return array{loc: string, lastmod: ?string}
     */
    private function normalizeSharedIndexEntry(SitemapIndexEntryDTO $entry): array
    {
        return $this->normalizeIndexValues($entry->loc, $entry->lastmod);
    }

    /**
     * @return array{loc: string, lastmod: ?string}
     */
    private function normalizeIndexValues(string $loc, ?string $lastmod): array
    {
        return [
            'loc' => SitemapUrlMapper::toSitemapLoc(trim($loc)),
            'lastmod' => $lastmod === null ? null : trim($lastmod),
        ];
    }

    /**
     * Reads an optional `lastmod`. Null or a blank text is a missing value, and another value must be a date that SitemapUrlDTO::isValidLastmod()
     * accepts.
     *
     * @param array<mixed> $sitemap
     */
    private function nullableIndexArrayString(array $sitemap, string $field): ?string
    {
        if (!array_key_exists($field, $sitemap) || $sitemap[$field] === null) {
            return null;
        }

        if (!is_scalar($sitemap[$field])) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a string.');
        }

        $value = trim((string) $sitemap[$field]);
        if (BlankText::isBlank($value)) {
            return null;
        }

        if (!SitemapUrlDTO::isValidLastmod($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be YYYY-MM-DD or a full date and time with a time zone.');
        }

        return $value;
    }

    /**
     * @return array{loc: string, lastmod: ?string, changefreq: ?string, priority: ?float, alternates: list<array{hreflang: string, url: string}>, images: list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>, videos: list<SitemapVideoDTO>, news: list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>}
     */
    private function normalizeUrlEntry(mixed $url): array
    {
        if ($url instanceof SitemapUrlDTO) {
            return [
                'loc' => SitemapUrlMapper::toSitemapLoc(trim($url->loc)),
                'lastmod' => $this->nullableNonEmptyString($url->lastmod),
                'changefreq' => $this->nullableNonEmptyString($url->changefreq),
                'priority' => $url->priority,
                'alternates' => $this->normalizeDtoAlternates($url->alternates),
                'images' => $this->normalizeDtoImages($url->images),
                'videos' => $url->videos,
                'news' => $this->normalizeDtoNews($url->news),
            ];
        }

        if (!is_array($url)) {
            throw SeoInvalidArgumentException::invalidValue('url', 'must be an array or a SitemapUrlDTO.');
        }

        OptionNames::requireKnown($url, ['loc', 'lastmod', 'changefreq', 'priority', 'alternates', 'images', 'videos', 'news'], 'key');
        $normalizedLoc = SitemapUrlMapper::toSitemapLoc(trim($this->requiredArrayString($url, 'loc')), 'loc');

        $lastmod = $this->nullableArrayString($url, 'lastmod');
        if ($lastmod !== null && !SitemapUrlDTO::isValidLastmod($lastmod)) {
            throw SeoInvalidArgumentException::invalidValue('lastmod', 'must be YYYY-MM-DD or a full date and time with a time zone.');
        }

        $changefreq = $this->nullableArrayString($url, 'changefreq');
        if ($changefreq !== null && !in_array($changefreq, SitemapUrlDTO::allowedChangefreqValues(), true)) {
            throw SeoInvalidArgumentException::invalidValue('changefreq', 'must be always, hourly, daily, weekly, monthly, yearly, or never.');
        }

        $priority = $this->nullableArrayFloat($url, 'priority');
        if ($priority !== null && (!is_finite($priority) || $priority < 0.0 || $priority > 1.0)) {
            throw SeoInvalidArgumentException::invalidValue('priority', 'must be from 0.0 to 1.0.');
        }

        return [
            'loc' => $normalizedLoc,
            'lastmod' => $lastmod,
            'changefreq' => $changefreq,
            'priority' => $priority,
            'alternates' => $this->normalizeArrayAlternates($url),
            'images' => $this->normalizeArrayImages($url),
            'videos' => $this->normalizeArrayVideos($url),
            'news' => $this->normalizeArrayNews($url),
        ];
    }

    /**
     * @param list<SitemapAlternateUrlDTO> $alternates
     * @return list<array{hreflang: string, url: string}>
     */
    private function normalizeDtoAlternates(array $alternates): array
    {
        $normalized = [];
        foreach ($alternates as $alternate) {
            $normalized[] = $this->normalizeAlternateValues($alternate->hreflang, $alternate->url);
        }

        return $normalized;
    }

    /**
     * @param list<SitemapImageDTO> $images
     * @return list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>
     */
    private function normalizeDtoImages(array $images): array
    {
        $normalized = [];
        foreach ($images as $image) {
            $normalized[] = $this->normalizeImageValues(
                $image->loc,
                $image->title,
                $image->caption,
                $image->geoLocation,
                $image->license,
            );
        }

        return $normalized;
    }

    /**
     * @param list<SitemapNewsDTO> $news
     * @return list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>
     */
    private function normalizeDtoNews(array $news): array
    {
        $normalized = [];
        foreach ($news as $newsEntry) {
            $normalized[] = $this->normalizeNewsValues(
                $newsEntry->publicationName,
                $newsEntry->publicationLanguage,
                $newsEntry->publicationDate,
                $newsEntry->title,
                $newsEntry->access,
                $newsEntry->genres,
                $newsEntry->keywords,
                $newsEntry->stockTickers,
            );
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $url
     * @return list<array{hreflang: string, url: string}>
     */
    private function normalizeArrayAlternates(array $url): array
    {
        if (!array_key_exists('alternates', $url) || $url['alternates'] === null) {
            return [];
        }

        if (!is_array($url['alternates']) || !$this->isListArray($url['alternates'])) {
            throw SeoInvalidArgumentException::invalidValue('alternates', 'must be a list of associative arrays.');
        }

        $normalized = [];
        foreach ($url['alternates'] as $index => $alternate) {
            try {
                if (!is_array($alternate) || $this->isListArray($alternate)) {
                    throw SeoInvalidArgumentException::invalidValue('alternates', 'must be a list of associative arrays.');
                }

                OptionNames::requireKnown($alternate, ['hreflang', 'url'], 'key');
                $normalized[] = $this->normalizeAlternateValues(
                    $this->requiredArrayString($alternate, 'hreflang'),
                    $this->requiredArrayString($alternate, 'url'),
                );
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("alternates[{$index}]", $exception);
            }
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $url
     * @return list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>
     */
    private function normalizeArrayImages(array $url): array
    {
        if (!array_key_exists('images', $url) || $url['images'] === null) {
            return [];
        }

        if (!is_array($url['images']) || !$this->isListArray($url['images'])) {
            throw SeoInvalidArgumentException::invalidValue('images', 'must be a list of associative arrays.');
        }

        $normalized = [];
        foreach ($url['images'] as $index => $image) {
            try {
                if (!is_array($image) || $this->isListArray($image)) {
                    throw SeoInvalidArgumentException::invalidValue('images', 'must be a list of associative arrays.');
                }

                OptionNames::requireKnown($image, ['loc', 'title', 'caption', 'geoLocation', 'license'], 'key');
                $normalized[] = $this->normalizeImageValues(
                    $this->requiredArrayString($image, 'loc'),
                    $this->nullableArrayString($image, 'title'),
                    $this->nullableArrayString($image, 'caption'),
                    $this->nullableArrayString($image, 'geoLocation'),
                    $this->nullableArrayString($image, 'license'),
                );
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("images[{$index}]", $exception);
            }
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $url
     * @return list<SitemapVideoDTO>
     */
    private function normalizeArrayVideos(array $url): array
    {
        if (!array_key_exists('videos', $url) || $url['videos'] === null) {
            return [];
        }

        if (!is_array($url['videos']) || !$this->isListArray($url['videos'])) {
            throw SeoInvalidArgumentException::invalidValue('videos', 'must be a list of associative arrays.');
        }

        $normalized = [];
        foreach ($url['videos'] as $index => $video) {
            try {
                if (!is_array($video) || $this->isListArray($video)) {
                    throw SeoInvalidArgumentException::invalidValue('videos', 'must be a list of associative arrays.');
                }

                OptionNames::requireKnown($video, ['thumbnailLoc', 'title', 'description', 'contentLoc', 'playerLoc', 'duration', 'publicationDate', 'expirationDate', 'rating', 'viewCount', 'familyFriendly', 'countries', 'countryRelationship', 'platforms', 'platformRelationship', 'requiresSubscription', 'uploader', 'uploaderInfo', 'live', 'tags'], 'key');
                $normalized[] = new SitemapVideoDTO(
                    $this->requiredArrayString($video, 'thumbnailLoc'),
                    $this->requiredArrayString($video, 'title'),
                    $this->requiredArrayString($video, 'description'),
                    $this->nullableArrayString($video, 'contentLoc'),
                    $this->nullableArrayString($video, 'playerLoc'),
                    $this->nullableArrayInt($video, 'duration'),
                    $this->nullableArrayString($video, 'publicationDate'),
                    $this->nullableArrayString($video, 'expirationDate'),
                    $this->nullableArrayFloat($video, 'rating'),
                    $this->nullableArrayInt($video, 'viewCount'),
                    $this->nullableArrayBool($video, 'familyFriendly'),
                    $this->arrayList($video, 'countries'),
                    $this->nullableArrayString($video, 'countryRelationship') ?? 'allow',
                    $this->arrayList($video, 'platforms'),
                    $this->nullableArrayString($video, 'platformRelationship') ?? 'allow',
                    $this->nullableArrayBool($video, 'requiresSubscription'),
                    $this->nullableArrayString($video, 'uploader'),
                    $this->nullableArrayString($video, 'uploaderInfo'),
                    $this->nullableArrayBool($video, 'live'),
                    $this->arrayList($video, 'tags'),
                );
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("videos[{$index}]", $exception);
            }
        }

        return $normalized;
    }

    /**
     * @param array<mixed> $url
     * @return list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>
     */
    private function normalizeArrayNews(array $url): array
    {
        if (!array_key_exists('news', $url) || $url['news'] === null) {
            return [];
        }

        if (!is_array($url['news']) || !$this->isListArray($url['news'])) {
            throw SeoInvalidArgumentException::invalidValue('news', 'must be a list of associative arrays.');
        }

        $normalized = [];
        foreach ($url['news'] as $index => $newsEntry) {
            try {
                if (!is_array($newsEntry) || $this->isListArray($newsEntry)) {
                    throw SeoInvalidArgumentException::invalidValue('news', 'must be a list of associative arrays.');
                }

                OptionNames::requireKnown($newsEntry, ['publicationName', 'publicationLanguage', 'publicationDate', 'title', 'access', 'genres', 'keywords', 'stockTickers'], 'key');
                $normalized[] = $this->normalizeNewsValues(
                    $this->requiredArrayString($newsEntry, 'publicationName'),
                    $this->requiredArrayString($newsEntry, 'publicationLanguage'),
                    $this->requiredArrayString($newsEntry, 'publicationDate'),
                    $this->requiredArrayString($newsEntry, 'title'),
                    $this->nullableArrayString($newsEntry, 'access'),
                    $this->nullableArrayString($newsEntry, 'genres'),
                    $this->nullableArrayString($newsEntry, 'keywords'),
                    $this->nullableArrayString($newsEntry, 'stockTickers'),
                );
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("news[{$index}]", $exception);
            }
        }

        return $normalized;
    }

    /**
     * @return array{hreflang: string, url: string}
     */
    private function normalizeAlternateValues(string $hreflang, string $url): array
    {
        $hreflang = trim($hreflang);
        $url = trim($url);
        if (BlankText::isBlank($hreflang)) {
            throw SeoInvalidArgumentException::emptyField('hreflang');
        }
        if (BlankText::isBlank($url)) {
            throw SeoInvalidArgumentException::emptyField('url');
        }
        if (!HreflangTagNormalizer::isStrictDomainCompatible($hreflang)) {
            throw SeoInvalidArgumentException::invalidValue('hreflang', 'must be a language code such as en, en-US, or x-default.');
        }
        $url = SitemapUrlMapper::toSitemapUrl($url, 'url');

        return [
            'hreflang' => HreflangTagNormalizer::normalize($hreflang),
            'url' => $url,
        ];
    }

    /**
     * @return array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}
     */
    private function normalizeImageValues(
        string $loc,
        ?string $title,
        ?string $caption,
        ?string $geoLocation,
        ?string $license,
    ): array {
        $loc = trim($loc);
        if (BlankText::isBlank($loc)) {
            throw SeoInvalidArgumentException::emptyField('loc');
        }
        $loc = SitemapUrlMapper::toSitemapUrl($loc, 'loc');

        $license = $this->nullableNonEmptyString($license);
        if ($license !== null) {
            $license = SitemapUrlMapper::toSitemapUrl($license, 'license');
        }

        return [
            'loc' => $loc,
            'title' => $this->nullableNonEmptyString($title),
            'caption' => $this->nullableNonEmptyString($caption),
            'geoLocation' => $this->nullableNonEmptyString($geoLocation),
            'license' => $license,
        ];
    }

    /**
     * @return array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}
     */
    private function normalizeNewsValues(
        string $publicationName,
        string $publicationLanguage,
        string $publicationDate,
        string $title,
        ?string $access,
        ?string $genres,
        ?string $keywords,
        ?string $stockTickers,
    ): array {
        $publicationName = trim($publicationName);
        if (BlankText::isBlank($publicationName)) {
            throw SeoInvalidArgumentException::emptyField('publicationName');
        }
        $publicationLanguage = trim($publicationLanguage);
        if (BlankText::isBlank($publicationLanguage)) {
            throw SeoInvalidArgumentException::emptyField('publicationLanguage');
        }
        $publicationDate = trim($publicationDate);
        if (BlankText::isBlank($publicationDate)) {
            throw SeoInvalidArgumentException::emptyField('publicationDate');
        }
        $title = trim($title);
        if (BlankText::isBlank($title)) {
            throw SeoInvalidArgumentException::emptyField('title');
        }

        return [
            'publicationName' => $publicationName,
            'publicationLanguage' => $publicationLanguage,
            'publicationDate' => $publicationDate,
            'title' => $title,
            'access' => $this->nullableNonEmptyString($access),
            'genres' => $this->nullableNonEmptyString($genres),
            'keywords' => $this->nullableNonEmptyString($keywords),
            'stockTickers' => $this->nullableNonEmptyString($stockTickers),
        ];
    }

    /**
     * @param array<mixed> $value
     */
    private function isListArray(array $value): bool
    {
        return array_is_list($value);
    }

    /**
     * Reads a text that must not be blank. A number or boolean is taken as text.
     *
     * @param array<mixed> $values
     */
    private function requiredArrayString(array $values, string $field): string
    {
        $value = $values[$field] ?? null;
        if ($value !== null && !is_scalar($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a string.');
        }
        if (BlankText::isBlank((string) $value)) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        return (string) $value;
    }

    /**
     * Reads an optional text. A number or boolean is taken as text, and null or a blank text is a missing value.
     *
     * @param array<mixed> $url
     */
    private function nullableArrayString(array $url, string $field): ?string
    {
        if (!array_key_exists($field, $url) || $url[$field] === null) {
            return null;
        }

        if (!is_scalar($url[$field])) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a string.');
        }

        return $this->nullableNonEmptyString((string) $url[$field]);
    }

    /**
     * Reads an optional number, also one written as text. Null and an empty string are a missing value.
     *
     * @param array<mixed> $url
     */
    private function nullableArrayFloat(array $url, string $field): ?float
    {
        if (!array_key_exists($field, $url) || $url[$field] === null || $url[$field] === '') {
            return null;
        }

        if (!is_int($url[$field]) && !is_float($url[$field]) && !is_string($url[$field])) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a number.');
        }

        if (!is_numeric($url[$field])) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a number.');
        }

        return (float) $url[$field];
    }

    /**
     * Reads an optional whole number, also one written as text. Null and an empty string are a missing value.
     *
     * @param array<mixed> $url
     */
    private function nullableArrayInt(array $url, string $field): ?int
    {
        if (!array_key_exists($field, $url) || $url[$field] === null || $url[$field] === '') {
            return null;
        }

        if (!is_int($url[$field]) && !is_string($url[$field])) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a whole number.');
        }

        if (filter_var($url[$field], FILTER_VALIDATE_INT) === false) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a whole number.');
        }

        return (int) $url[$field];
    }

    /**
     * @param array<mixed> $url
     */
    private function nullableArrayBool(array $url, string $field): ?bool
    {
        $value = $url[$field] ?? null;
        if ($value !== null && !is_bool($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a boolean.');
        }

        return $value;
    }

    /**
     * @param array<mixed> $url
     * @return array<mixed>
     */
    private function arrayList(array $url, string $field): array
    {
        $value = $url[$field] ?? [];
        if (!is_array($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a list of strings.');
        }

        return $value;
    }

    private function nullableNonEmptyString(?string $value): ?string
    {
        if ($value === null || BlankText::isBlank($value)) {
            return null;
        }

        return trim($value);
    }

    /**
     * @param array{loc: string, lastmod: ?string, changefreq: ?string, priority: ?float, alternates: list<array{hreflang: string, url: string}>, images: list<array{loc: string, title: ?string, caption: ?string, geoLocation: ?string, license: ?string}>, videos: list<SitemapVideoDTO>, news: list<array{publicationName: string, publicationLanguage: string, publicationDate: string, title: string, access: ?string, genres: ?string, keywords: ?string, stockTickers: ?string}>} $url
     * @param bool $declareAlternateNamespace true for a `<url>` without a `urlset`, which then declares the namespaces of its alternates, images,
     *   videos, and news itself
     */
    private function writeUrlEntry(XMLWriter $writer, array $url, bool $declareAlternateNamespace): void
    {
        $writer->startElement('url');
        if ($declareAlternateNamespace && $url['alternates'] !== []) {
            $writer->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        }
        if ($declareAlternateNamespace && $url['images'] !== []) {
            $writer->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');
        }
        if ($declareAlternateNamespace && $url['videos'] !== []) {
            $writer->writeAttribute('xmlns:video', 'http://www.google.com/schemas/sitemap-video/1.1');
        }
        if ($declareAlternateNamespace && $url['news'] !== []) {
            $writer->writeAttribute('xmlns:news', 'http://www.google.com/schemas/sitemap-news/0.9');
        }
        $this->writeTextElement($writer, 'loc', $url['loc']);

        if ($url['lastmod'] !== null) {
            $this->writeTextElement($writer, 'lastmod', $url['lastmod']);
        }
        if ($url['changefreq'] !== null) {
            $this->writeTextElement($writer, 'changefreq', $url['changefreq']);
        }
        if ($url['priority'] !== null) {
            $this->writeTextElement($writer, 'priority', self::formatPriority($url['priority']));
        }
        foreach ($url['alternates'] as $alternate) {
            $writer->startElement('xhtml:link');
            $writer->writeAttribute('rel', 'alternate');
            $writer->writeAttribute('hreflang', $alternate['hreflang']);
            $writer->writeAttribute('href', $alternate['url']);
            $writer->endElement();
        }
        // Google's image, video, and news schemas define a fixed element order.
        foreach ($url['images'] as $index => $image) {
            try {
                $writer->startElement('image:image');
                $this->writeTextElement($writer, 'image:loc', $image['loc']);
                if ($image['caption'] !== null) {
                    $this->writeTextElement($writer, 'image:caption', $image['caption']);
                }
                if ($image['geoLocation'] !== null) {
                    $this->writeTextElement($writer, 'image:geo_location', $image['geoLocation']);
                }
                if ($image['title'] !== null) {
                    $this->writeTextElement($writer, 'image:title', $image['title']);
                }
                if ($image['license'] !== null) {
                    $this->writeTextElement($writer, 'image:license', $image['license']);
                }
                $writer->endElement();
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("images[{$index}]", $exception);
            }
        }
        foreach ($url['videos'] as $index => $video) {
            try {
                $writer->startElement('video:video');
                $this->writeTextElement($writer, 'video:thumbnail_loc', SitemapUrlMapper::toSitemapUrl($video->thumbnailLoc));
                $this->writeTextElement($writer, 'video:title', $video->title);
                $this->writeTextElement($writer, 'video:description', $video->description);
                $this->writeOptionalElement($writer, 'video:content_loc', $video->contentLoc === null ? null : SitemapUrlMapper::toSitemapUrl($video->contentLoc));
                $this->writeOptionalElement($writer, 'video:player_loc', $video->playerLoc === null ? null : SitemapUrlMapper::toSitemapUrl($video->playerLoc));
                $this->writeOptionalElement($writer, 'video:duration', $video->duration);
                $this->writeOptionalElement($writer, 'video:expiration_date', $video->expirationDate);
                // The schema needs a plain decimal, and a cast can give an exponent such as 1.0E-5.
                $this->writeOptionalElement($writer, 'video:rating', $video->rating === null ? null : rtrim(rtrim(sprintf('%.10F', $video->rating), '0'), '.'));
                $this->writeOptionalElement($writer, 'video:view_count', $video->viewCount);
                $this->writeOptionalElement($writer, 'video:publication_date', $video->publicationDate);
                foreach ($video->tags as $tag) {
                    $this->writeTextElement($writer, 'video:tag', $tag);
                }
                $this->writeOptionalElement($writer, 'video:family_friendly', $video->familyFriendly);
                if ($video->countries !== []) {
                    $this->writeTextElement($writer, 'video:restriction', implode(' ', $video->countries), ['relationship' => $video->countryRelationship]);
                }
                $this->writeOptionalElement($writer, 'video:requires_subscription', $video->requiresSubscription);
                if ($video->uploader !== null) {
                    $this->writeTextElement($writer, 'video:uploader', $video->uploader, $video->uploaderInfo === null ? [] : ['info' => SitemapUrlMapper::toSitemapUrl($video->uploaderInfo)]);
                }
                if ($video->platforms !== []) {
                    $this->writeTextElement($writer, 'video:platform', implode(' ', $video->platforms), ['relationship' => $video->platformRelationship]);
                }
                $this->writeOptionalElement($writer, 'video:live', $video->live);
                $writer->endElement();
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("videos[{$index}]", $exception);
            }
        }
        foreach ($url['news'] as $index => $newsEntry) {
            try {
                $writer->startElement('news:news');
                $writer->startElement('news:publication');
                $this->writeTextElement($writer, 'news:name', $newsEntry['publicationName']);
                $this->writeTextElement($writer, 'news:language', $newsEntry['publicationLanguage']);
                $writer->endElement();
                if ($newsEntry['access'] !== null) {
                    $this->writeTextElement($writer, 'news:access', $newsEntry['access']);
                }
                if ($newsEntry['genres'] !== null) {
                    $this->writeTextElement($writer, 'news:genres', $newsEntry['genres']);
                }
                $this->writeTextElement($writer, 'news:publication_date', $newsEntry['publicationDate']);
                $this->writeTextElement($writer, 'news:title', $newsEntry['title']);
                if ($newsEntry['keywords'] !== null) {
                    $this->writeTextElement($writer, 'news:keywords', $newsEntry['keywords']);
                }
                if ($newsEntry['stockTickers'] !== null) {
                    $this->writeTextElement($writer, 'news:stock_tickers', $newsEntry['stockTickers']);
                }
                $writer->endElement();
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("news[{$index}]", $exception);
            }
        }

        $writer->endElement();
    }

    /**
     * @param array{loc: string, lastmod: ?string} $entry
     */
    private function writeIndexEntry(XMLWriter $writer, array $entry): void
    {
        $writer->startElement('sitemap');
        $this->writeTextElement($writer, 'loc', $entry['loc']);

        if ($entry['lastmod'] !== null) {
            $this->writeTextElement($writer, 'lastmod', $entry['lastmod']);
        }

        $writer->endElement();
    }

    private function writeOptionalElement(XMLWriter $writer, string $name, string|int|bool|null $value): void
    {
        if ($value !== null) {
            $this->writeTextElement($writer, $name, is_bool($value) ? ($value ? 'yes' : 'no') : (string) $value);
        }
    }

    /** Keeps up to six decimals, and at least one. */
    private static function formatPriority(float $priority): string
    {
        $formatted = rtrim(number_format($priority, 6, '.', ''), '0');

        return str_ends_with($formatted, '.') ? $formatted . '0' : $formatted;
    }

    /** @param array<string, string> $attributes */
    private function writeTextElement(XMLWriter $writer, string $name, string $value, array $attributes = []): void
    {
        // XMLWriter escapes markup but writes characters that XML 1.0 forbids, which makes the whole document unreadable.
        if (preg_match('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', $value) !== 0) {
            throw SeoInvalidArgumentException::invalidValue($name, 'must be valid UTF-8 and contain only characters allowed in XML 1.0.');
        }

        $writer->startElement($name);
        foreach ($attributes as $attribute => $attributeValue) {
            $writer->writeAttribute($attribute, $attributeValue);
        }
        $writer->text($value);
        $writer->endElement();
    }

    private function createWriter(): XMLWriter
    {
        $writer = new XMLWriter();
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');

        return $writer;
    }

    /** @param array<mixed> $entries */
    private static function requireEntryLimit(array $entries, string $field, string $advice): void
    {
        $count = count($entries);
        if ($count > self::MAX_ENTRIES) {
            throw SeoInvalidArgumentException::invalidValue($field, 'One sitemap file holds at most ' . self::MAX_ENTRIES . " entries, {$count} given. {$advice}");
        }
    }

    private static function requireByteLimit(string $xml): string
    {
        $bytes = strlen($xml);
        if ($bytes > self::MAX_BYTES) {
            throw SeoInvalidArgumentException::invalidValue('xml', 'One sitemap file holds at most ' . self::MAX_BYTES . " bytes, {$bytes} generated. Put fewer entries in each file.");
        }

        return $xml;
    }

    private function flushWriter(XMLWriter $writer): string
    {
        $xml = $writer->outputMemory();
        if ($xml === '') {
            throw SeoInvalidArgumentException::emptyField('xml');
        }

        return $xml;
    }
}
