<?php

declare(strict_types=1);

namespace Maatify\Seo\Preview\Factory;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Preview\DTO\SerpPreviewDTO;
use Maatify\Seo\Preview\Service\PreviewInput;

/** Builds the data of a search result preview for your admin page. */
final class SerpPreviewFactory
{
    public static function fromPreset(SeoPagePresetOutputDTO $preset): SerpPreviewDTO
    {
        return self::fromMetaTags($preset->metaTags, $preset->canonicalUrl, $preset->robots);
    }

    /** Null for the URL or the robots text uses the value of the metadata. */
    public static function fromMetaTags(MetaTagsDTO $metaTags, ?string $url = null, ?string $robots = null): SerpPreviewDTO
    {
        $previewUrl = $url ?? $metaTags->canonicalUrl;
        return new SerpPreviewDTO(
            $metaTags->title,
            $metaTags->description,
            $previewUrl,
            self::displayUrl($previewUrl),
            $robots ?? $metaTags->robots,
            self::warnings($metaTags->title, $metaTags->description, $previewUrl),
        );
    }

    /**
     * Reads `title`, `description`, `url` (or `canonical_url` or `canonicalUrl`), and `robots`, which is `index,follow` when it is missing.
     * A value that is not a string is ignored. Nothing throws: a missing title, description, or URL gives a warning in the result.
     *
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): SerpPreviewDTO
    {
        $title = PreviewInput::text($input, 'title') ?? '';
        $description = PreviewInput::text($input, 'description');
        $url = PreviewInput::text($input, 'url', 'canonical_url', 'canonicalUrl');
        $robots = PreviewInput::text($input, 'robots') ?? 'index,follow';
        $warnings = self::warnings($title, $description, $url);

        return new SerpPreviewDTO($title, $description, $url, self::displayUrl($url), $robots, $warnings);
    }

    /** Returns the host and path of a URL, as a preview shows them. A text without a host stays as given, and a missing URL gives null. */
    private static function displayUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        // parse_url() changes the bytes of non-ASCII characters on some systems.
        if (preg_match('~\A(?:[a-z][a-z0-9+.-]*:)?//(?:[^/?#]*@)?+(\[[^]]*]|[^:/?#]+)(?::[^/?#]*)?((?:/[^?#]*)?)(?:[?#]|\z)~i', $url, $matches) !== 1) {
            return $url;
        }

        return $matches[1] . $matches[2];
    }

    /** @return list<string> */
    private static function warnings(string $title, ?string $description, ?string $url): array
    {
        $warnings = [];
        if (BlankText::isBlank($title)) {
            $warnings[] = 'Missing title.';
        }
        if ($description === null || BlankText::isBlank($description)) {
            $warnings[] = 'Missing description.';
        }
        if ($url === null || BlankText::isBlank($url)) {
            $warnings[] = 'Missing canonical URL.';
        }
        return $warnings;
    }
}
