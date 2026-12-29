<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoDiagnosticTargetDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\SeoValidationResultDTO;

/**
 * The Open Graph checks that the validators and the reports share.
 *
 * @internal
 */
final class OpenGraphValidationSupport
{
    /**
     * The issue codes of SeoMetaValidator that build() repeats as diagnostics, with their field and rule source.
     *
     * @var array<string, array{field: string, origin: string, profile: string}>
     */
    private const LEGACY_CLASSIFICATIONS = [
        'title_too_short' => ['field' => 'title', 'origin' => 'heuristic', 'profile' => 'seo-default'],
        'title_too_long' => ['field' => 'title', 'origin' => 'heuristic', 'profile' => 'seo-default'],
        'description_too_short' => ['field' => 'description', 'origin' => 'heuristic', 'profile' => 'seo-default'],
        'description_too_long' => ['field' => 'description', 'origin' => 'heuristic', 'profile' => 'seo-default'],
        'missing_og_title' => ['field' => 'og:title', 'origin' => 'protocol', 'profile' => 'ogp'],
        'missing_og_description' => ['field' => 'og:description', 'origin' => 'heuristic', 'profile' => 'seo-default'],
        'missing_og_image' => ['field' => 'og:image', 'origin' => 'protocol', 'profile' => 'ogp'],
    ];

    /**
     * Returns the issues of $legacy together with the Open Graph diagnostics. The issues in LEGACY_CLASSIFICATIONS are repeated
     * as diagnostics, one for each code. The Open Graph checks run only when isActive() is true. $context is not used.
     *
     * @param array<string, mixed>|object $meta
     */
    public static function build(
        array|object $meta,
        SeoValidationResultDTO $legacy,
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        unset($context);
        $meta = PageMetadataReader::read($meta);

        /** @var list<SeoCompanionDiagnosticDTO> $diagnostics */
        $diagnostics = [];
        $classified = [];

        foreach ($legacy->issues as $issue) {
            $classification = self::classificationFor($issue->code);
            if ($classification === null || isset($classified[$issue->code])) {
                continue;
            }

            $classified[$issue->code] = true;
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: $issue->code,
                severity: $issue->severity,
                message: $issue->message,
                field: $classification['field'],
                origin: $classification['origin'],
                profile: $classification['profile'],
                target: new SeoDiagnosticTargetDTO('meta'),
                relatedLegacyCode: $issue->code,
            );
        }

        if (!self::isActive($meta)) {
            return new SeoCompanionValidationResultDTO($legacy, $diagnostics);
        }

        if (self::isMissing(self::openGraphValue($meta, ['og:type', 'type', 'openGraphType', 'open_graph_type']))) {
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'missing_og_type',
                severity: 'warning',
                message: 'og:type is required when Open Graph data is provided.',
                field: 'og:type',
                origin: 'protocol',
                profile: 'ogp',
                target: new SeoDiagnosticTargetDTO('meta'),
            );
        }

        if (self::isMissing(self::openGraphValue($meta, ['og:url', 'url', 'openGraphUrl', 'open_graph_url']))) {
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'missing_og_url',
                severity: 'warning',
                message: 'og:url is required when Open Graph data is provided.',
                field: 'og:url',
                origin: 'protocol',
                profile: 'ogp',
                target: new SeoDiagnosticTargetDTO('meta'),
            );
        }

        if (self::hasInvalidUrl($meta)) {
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'invalid_og_url',
                severity: 'warning',
                message: 'og:url should be a valid absolute HTTP or HTTPS URL.',
                field: 'og:url',
                origin: 'protocol',
                profile: 'ogp',
                target: new SeoDiagnosticTargetDTO('meta'),
            );
        }

        if (self::hasInvalidImageUrl($meta)) {
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'invalid_og_image',
                severity: 'warning',
                message: 'og:image should be a valid absolute HTTP or HTTPS URL.',
                field: 'og:image',
                origin: 'protocol',
                profile: 'ogp',
                target: new SeoDiagnosticTargetDTO('meta'),
            );
        }

        if (self::hasImageWithoutAlt($meta)) {
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'missing_og_image_alt',
                severity: 'info',
                message: 'A page that specifies og:image should also specify og:image:alt.',
                field: 'og:image:alt',
                origin: 'protocol',
                profile: 'ogp',
                target: new SeoDiagnosticTargetDTO('meta'),
            );
        }

        return new SeoCompanionValidationResultDTO($legacy, $diagnostics);
    }

    /** @return array{field: string, origin: string, profile: string}|null */
    private static function classificationFor(string $code): ?array
    {
        return self::LEGACY_CLASSIFICATIONS[$code] ?? null;
    }

    /**
     * A nested Open Graph value or one of these flat fields starts the checks.
     *
     * @internal
     * @param array<string, mixed>|object $meta
     */
    public static function isActive(array|object $meta): bool
    {
        $og = self::value($meta, ['openGraph', 'og']);

        return is_array($og)
            || is_object($og)
            || self::value($meta, ['openGraphTitle', 'open_graph_title']) !== null
            || self::value($meta, ['openGraphDescription', 'open_graph_description']) !== null
            || self::value($meta, ['openGraphImage', 'open_graph_image']) !== null
            || self::value($meta, ['openGraphType', 'open_graph_type']) !== null
            || self::value($meta, ['openGraphUrl', 'open_graph_url']) !== null;
    }

    /**
     * False when the page has no og:url, because that is another problem.
     *
     * @internal
     * @param array<string, mixed>|object $meta
     */
    public static function hasInvalidUrl(array|object $meta): bool
    {
        $url = self::openGraphValue($meta, ['og:url', 'url', 'openGraphUrl', 'open_graph_url']);

        return !self::isMissing($url) && !HttpUrlValidator::isValid((string) self::stringValue($url));
    }

    /**
     * Whether one of the images has an invalid URL. False when there is no image.
     *
     * @internal
     * @param array<string, mixed>|object $meta
     */
    public static function hasInvalidImageUrl(array|object $meta): bool
    {
        return array_filter(self::imageUrls($meta, false), static fn(string $url): bool => !HttpUrlValidator::isValid($url)) !== [];
    }

    /**
     * @internal
     * @param array<string, mixed>|object $meta
     */
    public static function hasSvgImage(array|object $meta): bool
    {
        return array_filter(self::imageUrls($meta, false), self::isSvg(...)) !== [];
    }

    /** @internal Reads the file name, because the package does not open the image. */
    public static function isSvg(string $url): bool
    {
        return preg_match('~\.svgz?\z~i', trim(explode('#', explode('?', $url, 2)[0], 2)[0])) === 1;
    }

    /**
     * Whether the page gives a width under 300 pixels, the minimum of WhatsApp, or a height under 200, the minimum of Facebook.
     *
     * @internal
     * @param array<string, mixed>|object $meta
     */
    public static function hasSmallImage(array|object $meta): bool
    {
        $og = self::value($meta, ['openGraph', 'og']);
        $isNested = is_array($og) || is_object($og);
        $source = $isNested ? $og : $meta;
        if (self::imageUrls($meta, false) === []) {
            return false;
        }
        $widthNames = $isNested ? ['og:image:width', 'openGraphImageWidth', 'open_graph_image_width'] : ['openGraphImageWidth', 'open_graph_image_width'];
        $heightNames = str_replace('width', 'height', str_replace('Width', 'Height', $widthNames));
        if (self::isSmallSize(self::value($source, $widthNames), self::value($source, $heightNames))) {
            return true;
        }
        foreach ($isNested ? ['og:image', 'image', 'openGraphImage', 'open_graph_image'] : ['openGraphImage', 'open_graph_image'] as $name) {
            $image = self::value($source, [$name]);
            foreach (is_array($image) && self::isImageList($image) ? $image : [$image] as $item) {
                if ((is_array($item) || is_object($item)) && self::isSmallSize(self::value($item, ['width', 'og:image:width']), self::value($item, ['height', 'og:image:height']))) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function isSmallSize(mixed $width, mixed $height): bool
    {
        return (is_numeric($width) && $width < 300) || (is_numeric($height) && $height < 200);
    }

    /**
     * Reads a value from the nested Open Graph data, or, when there is none, from the flat fields of the page, where `url` and
     * `type` do not belong to Open Graph.
     *
     * @param array<string, mixed>|object $meta
     * @param list<string> $names
     */
    private static function openGraphValue(array|object $meta, array $names): mixed
    {
        $og = self::value($meta, ['openGraph', 'og']);
        if (is_array($og) || is_object($og)) {
            return self::value($og, $names);
        }

        $topLevelNames = match ($names[0] ?? null) {
            'og:type' => ['openGraphType', 'open_graph_type'],
            'og:url' => ['openGraphUrl', 'open_graph_url'],
            default => $names,
        };

        return self::value($meta, $topLevelNames);
    }

    /** @param array<string, mixed>|object $meta */
    private static function hasImageWithoutAlt(array|object $meta): bool
    {
        $og = self::value($meta, ['openGraph', 'og']);
        $isNested = is_array($og) || is_object($og);
        $source = $isNested ? $og : $meta;
        // One alt text next to the images describes one image only.
        $altNames = $isNested ? ['og:image:alt', 'openGraphImageAlt', 'open_graph_image_alt'] : ['openGraphImageAlt', 'open_graph_image_alt'];

        return count(array_unique(self::imageUrls($meta, true))) > (self::isMissing(self::value($source, $altNames)) ? 0 : 1);
    }

    /**
     * @param array<string, mixed>|object $meta
     * @return list<string>
     */
    private static function imageUrls(array|object $meta, bool $withoutAltOnly): array
    {
        $og = self::value($meta, ['openGraph', 'og']);
        $isNested = is_array($og) || is_object($og);
        $source = $isNested ? $og : $meta;
        $imageNames = $isNested ? ['og:image', 'og:image:url', 'image', 'openGraphImage', 'open_graph_image'] : ['openGraphImage', 'open_graph_image'];
        $urls = [];
        foreach ($imageNames as $imageName) {
            array_push($urls, ...self::readImageUrls(self::value($source, [$imageName]), $withoutAltOnly));
        }

        return $urls;
    }

    /**
     * A string key means that the array is one image. A list may have gaps in its keys, for example after array_filter().
     *
     * @internal
     * @param array<array-key, mixed> $image
     */
    public static function isImageList(array $image): bool
    {
        return array_filter(array_keys($image), is_string(...)) === [];
    }

    /**
     * An image is a URL, an object or array that holds its URL and alt text, or a list of them.
     *
     * @return list<string>
     */
    private static function readImageUrls(mixed $image, bool $withoutAltOnly): array
    {
        if (is_array($image) && self::isImageList($image)) {
            return array_merge(...array_map(static fn(mixed $item): array => self::readImageUrls($item, $withoutAltOnly), array_values($image)));
        }

        if (is_array($image) || is_object($image)) {
            if ($withoutAltOnly && !self::isMissing(self::value($image, ['alt', 'og:image:alt']))) {
                return [];
            }

            $image = self::value($image, ['url', 'og:image', 'og:image:url']);
        }

        $url = self::stringValue($image);

        return $url === null || $url === '' ? [] : [$url];
    }

    /**
     * Returns the value of the first name that exists. In an array, a name with null counts as existing, so the names after it
     * are not read.
     *
     * @param array<mixed, mixed>|object $source
     * @param list<string> $names
     */
    private static function value(array|object $source, array $names): mixed
    {
        foreach ($names as $name) {
            if (is_array($source) && array_key_exists($name, $source)) {
                return $source[$name];
            }

            if (is_object($source) && isset($source->{$name})) {
                return $source->{$name};
            }
        }

        return null;
    }

    private static function isMissing(mixed $value): bool
    {
        $stringValue = self::stringValue($value);

        return $stringValue === null || $stringValue === '';
    }

    /** Returns the trimmed text of a string or number, an empty text for a blank one, and null for any other value. */
    private static function stringValue(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value) || is_int($value) || (is_float($value) && !is_nan($value))) {
            return BlankText::isBlank((string) $value) ? '' : trim((string) $value);
        }

        return null;
    }
}
