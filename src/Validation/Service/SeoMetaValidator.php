<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\CharacterCounter;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\Common\Service\OptionNames;
use Maatify\Seo\Common\Service\ReadableText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;
use Maatify\Seo\Validation\DTO\SeoValidationIssueDTO;
use Maatify\Seo\Validation\DTO\SeoValidationResultDTO;

/** Checks the metadata and JSON-LD of a page. Problems in the page are returned as issues, not thrown. */
final class SeoMetaValidator
{
    /** Rules that only one crawler has. */
    private const CRAWLER_RULES = ['pinterest' => ['nopin'], 'seznambot' => ['nofeaturedsnippet'], 'yandex' => ['archive']];

    /**
     * Checks the values of one page. The defaults are a title of 10 to 60 characters, a description of 50 to 160, and no
     * required canonical URL.
     *
     * @param array<string, mixed>|object $meta a FluentSeoBuilder, a preset result, a SeoPagePayloadDTO, a MetaTagsDTO, or an array or object with the same values
     * @param array<string, mixed> $options titleMinLength, titleMaxLength, descriptionMinLength, descriptionMaxLength, and requireCanonical
     * @throws SeoInvalidArgumentException When an option is unknown or has a wrong type, a minimum is negative or above its
     *   maximum, a maximum is below 1, or $meta is a SeoHeadHtmlDTO, which holds rendered HTML.
     */
    public static function validate(array|object $meta, array $options = []): SeoValidationResultDTO
    {
        OptionNames::requireKnown($options, ['titleMinLength', 'titleMaxLength', 'descriptionMinLength', 'descriptionMaxLength', 'requireCanonical']);
        $titleMinLength = self::intOption($options, 'titleMinLength', 10);
        $titleMaxLength = self::intOption($options, 'titleMaxLength', 60);
        $descriptionMinLength = self::intOption($options, 'descriptionMinLength', 50);
        $descriptionMaxLength = self::intOption($options, 'descriptionMaxLength', 160);
        $requireCanonical = self::boolOption($options, 'requireCanonical', false);

        if ($titleMinLength < 0 || $titleMaxLength < 1 || $titleMinLength > $titleMaxLength) {
            throw SeoInvalidArgumentException::invalidValue('title length limits', 'Expected non-negative minimum less than or equal to maximum.');
        }

        if ($descriptionMinLength < 0 || $descriptionMaxLength < 1 || $descriptionMinLength > $descriptionMaxLength) {
            throw SeoInvalidArgumentException::invalidValue('description length limits', 'Expected non-negative minimum less than or equal to maximum.');
        }

        $meta = PageMetadataReader::read($meta);
        $issues = [];
        $title = self::stringValue(self::value($meta, ['title', 'metaTitle']));
        if ($title === null || $title === '') {
            $issues[] = self::issue('missing_title', 'error', 'Meta title is required.', 'title');
        } else {
            self::validateLength($issues, $title, 'title', $titleMinLength, $titleMaxLength, 'title');
        }

        $description = self::stringValue(self::value($meta, ['description', 'metaDescription']));
        if ($description === null || $description === '') {
            $issues[] = self::issue('missing_description', 'warning', 'Meta description is recommended.', 'description');
        } else {
            self::validateLength($issues, $description, 'description', $descriptionMinLength, $descriptionMaxLength, 'description');
        }

        $canonical = self::stringValue(self::value($meta, ['canonical', 'canonicalUrl', 'canonical_url']));
        if ($canonical === null || $canonical === '') {
            if ($requireCanonical) {
                $issues[] = self::issue('missing_canonical', 'warning', 'Canonical URL is recommended.', 'canonical');
            }
        } elseif (!HttpUrlValidator::isValid($canonical)) {
            $issues[] = self::issue('invalid_canonical', 'error', 'Canonical URL must be a valid absolute URL.', 'canonical');
        }

        $robots = self::value($meta, ['robots']);
        self::validateRobots($issues, $robots);
        $crawlerRobots = self::value($meta, ['crawlerRobots', 'crawler_robots']);
        foreach (is_array($crawlerRobots) ? $crawlerRobots : [] as $crawler => $tag) {
            // A crawler may have other rules than the general tag, so each tag is checked alone.
            if (is_string($crawler)) {
                // The form of the preset option, such as `['bingbot' => 'nosnippet']`.
                self::validateRobots($issues, $tag, $crawler);
                self::validateCrawlerSupport($issues, $robots, $tag, $crawler);
            } elseif (is_array($tag) && is_string($tag['name'] ?? null)) {
                self::validateRobots($issues, $tag['content'] ?? null, $tag['name']);
                self::validateCrawlerSupport($issues, $robots, $tag['content'] ?? null, $tag['name']);
            }
        }
        self::validateOpenGraph($issues, $meta);
        self::validateTwitter($issues, $meta);
        self::validateJsonLd($issues, self::value($meta, ['jsonLd', 'json_ld', 'schema', 'schemas']));

        return new SeoValidationResultDTO($issues);
    }

    /**
     * Does the same as validate(), and also returns diagnostics with the rule source for the title and description lengths, and
     * for Open Graph fields that are missing or have an invalid URL. The other issues are only in `legacy`. $context is not
     * used.
     *
     * @param array<string, mixed>|object $meta the same values as for validate()
     * @param array<string, mixed> $options the options of validate()
     * @throws SeoInvalidArgumentException In the same cases as validate().
     */
    public static function validateWithCompanion(
        array|object $meta,
        array $options = [],
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $legacy = self::validate($meta, $options);

        return OpenGraphValidationSupport::build($meta, $legacy, $context);
    }

    /** @param array<string, mixed> $options */
    private static function intOption(array $options, string $key, int $default): int
    {
        if (!array_key_exists($key, $options)) {
            return $default;
        }

        if (!is_int($options[$key])) {
            throw SeoInvalidArgumentException::invalidValue($key, 'Expected integer.');
        }

        return $options[$key];
    }

    /** @param array<string, mixed> $options */
    private static function boolOption(array $options, string $key, bool $default): bool
    {
        if (!array_key_exists($key, $options)) {
            return $default;
        }

        if (!is_bool($options[$key])) {
            throw SeoInvalidArgumentException::invalidValue($key, 'Expected boolean.');
        }

        return $options[$key];
    }

    /**
     * Returns the value of the first name that exists. In an array, a name with null counts as existing, so the names after it
     * are not read.
     *
     * @param array<array-key, mixed>|object $source
     * @param list<array-key> $names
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

    /** @param list<SeoValidationIssueDTO> $issues */
    private static function validateLength(array &$issues, string $value, string $codePrefix, int $min, int $max, string $field): void
    {
        $length = CharacterCounter::count($value);
        if ($length < $min) {
            $issues[] = self::issue($codePrefix . '_too_short', 'warning', ucfirst($field) . ' is shorter than the recommended length.', $field);
        }
        if ($length > $max) {
            $issues[] = self::issue($codePrefix . '_too_long', 'warning', ucfirst($field) . ' is longer than the recommended length.', $field);
        }
    }

    /** @param list<SeoValidationIssueDTO> $issues */
    private static function validateRobots(array &$issues, mixed $robots, ?string $crawler = null): void
    {
        $field = $crawler === null ? 'robots' : 'crawlerRobots.' . $crawler;
        // A `MetaRobotsBuilder` is a text too.
        $robots = $robots instanceof \Stringable ? (string) $robots : $robots;
        $directives = self::robotsDirectives($robots);

        if (in_array('index', $directives, true) && in_array('noindex', $directives, true)) {
            $issues[] = self::issue('robots_index_conflict', 'warning', 'Robots directives include conflicting index values.', $field);
        }
        if (in_array('follow', $directives, true) && in_array('nofollow', $directives, true)) {
            $issues[] = self::issue('robots_follow_conflict', 'warning', 'Robots directives include conflicting follow values.', $field);
        }

        foreach (self::unknownRobotsDirectives($robots, $crawler) as $directive) {
            $message = $crawler === null ? "Google does not document the robots directive [{$directive}]" : "The package does not know the directive [{$directive}] in the {$crawler} tag";
            $issues[] = self::issue('robots_unknown_directive', 'warning', $message . '. Check its spelling.', $field);
        }
        foreach (array_unique($directives) as $directive) {
            if (GoogleRobotsMetaValidator::isLimitWithValidValue($directive) === false) {
                $issues[] = self::issue('robots_invalid_value', 'warning', "The robots directive [{$directive}] has no valid value. Write a number such as max-snippet:50 or max-video-preview:-1, and none, standard, or large for max-image-preview.", $field);
            }
        }
    }

    /**
     * Reports a rule that the crawler may not follow, by the documentation of its company.
     *
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateCrawlerSupport(array &$issues, mixed $robots, mixed $crawlerRobots, string $crawler): void
    {
        $directives = self::robotsDirectives($crawlerRobots);
        $general = self::robotsDirectives($robots);
        $name = strtolower($crawler);
        if ($name === 'yandex') {
            foreach (['index', 'follow'] as $rule) {
                if (in_array("no{$rule}", $directives, true) && in_array($rule, $general, true)) {
                    $issues[] = self::issue('yandex_robots_conflict', 'warning', "Yandex may ignore no{$rule}, because the robots tag for all crawlers has {$rule}, and Yandex follows the rule that allows more. Leave out index, follow, and all there, which are the default, such as robots('max-image-preview:large').", 'crawlerRobots.' . $crawler);
                }
            }
        }
        if (in_array($name, ['googlebot', 'googlebot-news'], true)) {
            foreach (['index', 'follow'] as $rule) {
                if (in_array($rule, $directives, true) && !in_array("no{$rule}", $directives, true) && in_array("no{$rule}", $general, true)) {
                    $issues[] = self::issue('googlebot_rule_without_effect', 'warning', "Google applies the restrictive rules of both tags, so {$rule} in the {$crawler} tag has no effect while the robots tag for all crawlers has no{$rule}. Remove no{$rule} there, and write it only in the tags of the other crawlers.", 'crawlerRobots.' . $crawler);
                }
            }
        }
        if ($name === 'seznambot') {
            foreach (['index', 'follow'] as $rule) {
                $isForbidden = in_array("no{$rule}", $directives, true);
                // The same rule for all crawlers already does what the user wants.
                if (($isForbidden || in_array($rule, $directives, true)) && $isForbidden !== in_array("no{$rule}", $general, true)) {
                    $issues[] = self::issue('seznambot_rule_unsupported', 'warning', 'Seznam ignores ' . ($isForbidden ? "no{$rule}" : $rule) . ' in a tag with its name, and follows only the robots tag for all crawlers. Write the rule there only if you want it for every crawler, Google too.', 'crawlerRobots.' . $crawler);
                }
            }
        }
    }

    /** @return list<string> the rules in lower case, with the meaning of `none` and `all` */
    private static function robotsDirectives(mixed $robots): array
    {
        $robots = $robots instanceof \Stringable ? (string) $robots : $robots;
        // The value of `max-image-preview: none` is not a directive, so it stays with its name.
        $text = (string) preg_replace('/(max-[a-z-]+)\s*:\s*/', '$1:', strtolower(implode(',', array_filter(is_array($robots) ? $robots : [$robots], is_string(...)))));
        $directives = preg_split('/[\s,]+/', $text) ?: [];
        // Google reads `none` as `noindex, nofollow`, and `all` as no limit, which is `index, follow`.
        foreach (['none' => ['noindex', 'nofollow'], 'all' => ['index', 'follow']] as $short => $meaning) {
            if (in_array($short, $directives, true)) {
                array_push($directives, ...$meaning);
            }
        }

        return $directives;
    }

    /** @return list<string> */
    private static function unknownRobotsDirectives(mixed $robots, ?string $crawler): array
    {
        $known = [...GoogleRobotsMetaValidator::KNOWN_RULES, ...GoogleRobotsMetaValidator::UNUSED_RULES, ...(self::CRAWLER_RULES[strtolower($crawler ?? '')] ?? [])];
        $isKnown = static fn(string $directive): bool => in_array(strtolower($directive), $known, true)
            || GoogleRobotsMetaValidator::isLimitWithValidValue($directive) !== null
            || in_array(strtolower($directive), GoogleRobotsMetaValidator::BING_RULES, true);
        $unknown = [];
        foreach (is_array($robots) ? $robots : [$robots] as $entry) {
            foreach (is_string($entry) ? explode(',', $entry) : [] as $directive) {
                $directive = (string) preg_replace('/\s*:\s*/', ':', BlankText::isBlank($directive) ? '' : trim($directive));
                // The date may hold spaces and a comma, so the rest of the entry cannot be told apart from it.
                $beforeDate = preg_split('/(?:\A|\s)unavailable_after:/i', $directive, 2) ?: [''];
                $hasDate = isset($beforeDate[1]);
                $directive = trim($beforeDate[0]);
                // The conflict checks above also accept spaces between the directives.
                $words = preg_split('/\s+/', $directive, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                array_push($unknown, ...array_filter($words, static fn(string $word): bool => !$isKnown($word)));
                if ($hasDate) {
                    break;
                }
            }
        }

        return array_values(array_unique($unknown));
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $meta
     */
    private static function validateOpenGraph(array &$issues, array|object $meta): void
    {
        $og = self::value($meta, ['openGraph', 'og']);
        if (!OpenGraphValidationSupport::isActive($meta)) {
            return;
        }
        if (OpenGraphValidationSupport::hasInvalidUrl($meta)) {
            $issues[] = self::issue('invalid_og_url', 'warning', 'og:url should be a valid absolute HTTP or HTTPS URL.', 'og:url');
        }
        if (OpenGraphValidationSupport::hasInvalidImageUrl($meta)) {
            $issues[] = self::issue('invalid_og_image', 'warning', 'og:image should be a valid absolute HTTP or HTTPS URL.', 'og:image');
        }
        if (OpenGraphValidationSupport::hasSvgImage($meta)) {
            $issues[] = self::issue('og_image_svg', 'warning', 'An og:image is an SVG file, which sharing apps may not show. Use a JPG or PNG image.', 'og:image');
        }
        if (OpenGraphValidationSupport::hasSmallImage($meta)) {
            $issues[] = self::issue('og_image_too_small', 'warning', 'An og:image is smaller than 300 x 200 pixels, so an app may not show it. An image of 1200 x 630 pixels is recommended.', 'og:image');
        }
        $source = is_array($og) || is_object($og) ? $og : $meta;
        $alternates = self::value($source, ['og:locale:alternate', 'alternateLocales']);
        $locales = [
            self::value($source, ['og:locale', 'locale', 'openGraphLocale', 'open_graph_locale']),
            ...(is_array($alternates) ? array_values($alternates) : [$alternates]),
            ...SocialTagReader::locales(self::value($meta, ['openGraphTags', 'open_graph_tags'])),
        ];
        foreach (array_unique(array_filter($locales, static fn(mixed $locale): bool => is_string($locale) && !BlankText::isBlank($locale))) as $locale) {
            if (preg_match('/\A[a-z]{2,3}_[A-Z]{2}\z/', trim($locale)) !== 1) {
                $issues[] = self::issue('invalid_og_locale', 'warning', 'The Open Graph locale [' . ReadableText::from($locale) . '] should be a language and a country, such as ar_EG.', 'og:locale');
            }
        }
        if (is_array($og) || is_object($og)) {
            /** @var array<string, mixed>|object $ogSource */
            $ogSource = $og;
            self::requireOpenGraphField($issues, $ogSource, 'og:title', ['og:title', 'title', 'openGraphTitle', 'open_graph_title']);
            self::requireOpenGraphField($issues, $ogSource, 'og:description', ['og:description', 'description', 'openGraphDescription', 'open_graph_description']);
            self::requireOpenGraphImage($issues, $ogSource, ['og:image', 'og:image:url', 'image', 'openGraphImage', 'open_graph_image']);
            return;
        }

        self::requireOpenGraphField($issues, $meta, 'og:title', ['openGraphTitle', 'open_graph_title']);
        self::requireOpenGraphField($issues, $meta, 'og:description', ['openGraphDescription', 'open_graph_description']);
        if (!self::hasOpenGraphImage(SocialTagReader::images(self::value($meta, ['openGraphTags', 'open_graph_tags']), 'og'))) {
            self::requireOpenGraphImage($issues, $meta, ['openGraphImage', 'open_graph_image']);
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $meta
     */
    private static function validateTwitter(array &$issues, array|object $meta): void
    {
        $twitter = self::value($meta, ['twitter']);
        $image = is_array($twitter) || is_object($twitter)
            ? self::value($twitter, ['image', 'twitter:image', 'twitter:image:src', 'twitterImage', 'twitter_image'])
            : self::value($meta, ['twitterImage', 'twitter_image']);
        $urls = array_map(
            static fn(mixed $item): mixed => is_array($item) || is_object($item) ? self::value($item, ['url', 'twitter:image', 'twitter:image:src']) : $item,
            is_array($image) && OpenGraphValidationSupport::isImageList($image) ? $image : [$image],
        );
        $urls = array_filter($urls, static fn(mixed $url): bool => is_string($url) && !BlankText::isBlank($url));
        if (array_filter($urls, static fn(string $url): bool => !HttpUrlValidator::isValid(trim($url))) !== []) {
            $issues[] = self::issue('invalid_twitter_image', 'warning', 'twitter:image should be a valid absolute HTTP or HTTPS URL.', 'twitter.image');
        }
        if (array_filter($urls, OpenGraphValidationSupport::isSvg(...)) !== []) {
            $issues[] = self::issue('twitter_image_svg', 'warning', 'twitter:image is an SVG file, which X does not support. Use a JPG or PNG image.', 'twitter.image');
        }
        $card = self::stringValue(is_array($twitter) || is_object($twitter)
            ? self::value($twitter, ['card', 'twitter:card', 'twitterCard', 'twitter_card'])
            : self::value($meta, ['twitterCard', 'twitter_card']));
        if ($card !== null && $card !== '' && !in_array($card, ['summary', 'summary_large_image', 'app', 'player'], true)) {
            $issues[] = self::issue('invalid_twitter_card', 'warning', "twitter:card [" . ReadableText::from($card) . "] is not a known card. Use summary, summary_large_image, app, or player.", 'twitter.card');
        }
        $hasTwitter = is_array($twitter) || is_object($twitter) || self::value($meta, ['twitterCard', 'twitter_card']) !== null || self::value($meta, ['twitterTitle', 'twitter_title']) !== null || self::value($meta, ['twitterDescription', 'twitter_description']) !== null;
        if (!$hasTwitter) {
            return;
        }
        if (is_array($twitter) || is_object($twitter)) {
            /** @var array<string, mixed>|object $twitterSource */
            $twitterSource = $twitter;
            self::requireTwitterField($issues, $twitterSource, 'card', ['card', 'twitter:card', 'twitterCard', 'twitter_card']);
            self::requireTwitterField($issues, $twitterSource, 'title', ['title', 'twitter:title', 'twitterTitle', 'twitter_title']);
            self::requireTwitterField($issues, $twitterSource, 'description', ['description', 'twitter:description', 'twitterDescription', 'twitter_description']);
            return;
        }

        self::requireTwitterField($issues, $meta, 'card', ['twitterCard', 'twitter_card']);
        self::requireTwitterField($issues, $meta, 'title', ['twitterTitle', 'twitter_title']);
        self::requireTwitterField($issues, $meta, 'description', ['twitterDescription', 'twitter_description']);
    }


    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $source
     * @param list<string> $fieldNames
     */
    private static function requireOpenGraphField(array &$issues, array|object $source, string $field, array $fieldNames): void
    {
        $value = self::stringValue(self::value($source, $fieldNames));
        if ($value === null || $value === '') {
            $issues[] = self::issue('missing_' . str_replace(':', '_', $field), 'warning', $field . ' is recommended when OpenGraph data is provided.', $field);
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $source
     * @param list<string> $fieldNames
     */
    private static function requireOpenGraphImage(array &$issues, array|object $source, array $fieldNames): void
    {
        foreach ($fieldNames as $fieldName) {
            if (self::hasOpenGraphImage(self::value($source, [$fieldName]))) {
                return;
            }
        }

        $issues[] = self::issue('missing_og_image', 'warning', 'og:image is recommended when OpenGraph data is provided.', 'og:image');
    }

    /** An image is a URL, an object or array that holds its URL, or a list of them. */
    private static function hasOpenGraphImage(mixed $image): bool
    {
        if (is_array($image) && OpenGraphValidationSupport::isImageList($image)) {
            foreach ($image as $item) {
                if (self::hasOpenGraphImage($item)) {
                    return true;
                }
            }

            return false;
        }

        if (is_array($image) || is_object($image)) {
            $image = self::value($image, ['url', 'og:image', 'og:image:url']);
        }

        return !in_array(self::stringValue($image), [null, ''], true);
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<string, mixed>|object $source
     * @param list<string> $fieldNames
     */
    private static function requireTwitterField(array &$issues, array|object $source, string $field, array $fieldNames): void
    {
        $value = self::stringValue(self::value($source, $fieldNames));
        if ($value === null || $value === '') {
            $issues[] = self::issue('missing_twitter_' . $field, 'warning', 'Twitter ' . $field . ' is recommended when Twitter data is provided.', 'twitter.' . $field);
        }
    }

    /**
     * Returns the content that JsonLdScriptRenderer writes for a builder or schema DTO, and any other value as it is.
     *
     * @throws JsonLdBuildException When a builder contains itself or has too many levels.
     */
    private static function jsonLdSchemaContent(mixed $schema): mixed
    {
        return match (true) {
            $schema instanceof JsonLdSchemaDTO, $schema instanceof JsonLdBuilderInterface && $schema instanceof \JsonSerializable => $schema->jsonSerialize(),
            $schema instanceof JsonLdBuilderInterface => $schema->toArray(),
            default => $schema,
        };
    }

    /** @param list<SeoValidationIssueDTO> $issues */
    private static function validateJsonLd(array &$issues, mixed $jsonLd): void
    {
        if ($jsonLd === null) {
            return;
        }

        // JsonLdScriptRenderer reads an array with gaps in its integer keys as a list, also inside a schema.
        $isSchemaList = is_array($jsonLd) && array_is_list(ListKeys::reindex($jsonLd));

        try {
            $jsonLd = self::jsonLdSchemaContent($jsonLd);
        } catch (JsonLdBuildException) {
            $issues[] = self::unwritableJsonLdIssue('jsonLd');
            return;
        }

        if (!is_array($jsonLd) || $jsonLd === []) {
            $issues[] = self::issue('invalid_json_ld', 'warning', 'JSON-LD schema data should be a non-empty array, a JsonLdSchemaDTO, or a JSON-LD builder.', 'jsonLd');
            return;
        }

        if (!$isSchemaList && !array_is_list($jsonLd)) {
            $jsonLd = self::readJsonLdSchema($jsonLd);
            if ($jsonLd === null) {
                $issues[] = self::unwritableJsonLdIssue('jsonLd');
                return;
            }

            self::validateJsonLdContext($issues, $jsonLd, 'jsonLd');
            if (self::isJsonLdGraphDocument($jsonLd)) {
                self::validateJsonLdGraph($issues, $jsonLd, 'jsonLd');
                return;
            }

            self::validateJsonLdNode($issues, $jsonLd, 'jsonLd');
            return;
        }

        foreach ($jsonLd as $key => $schema) {
            try {
                $schema = self::jsonLdSchemaContent($schema);
            } catch (JsonLdBuildException) {
                $issues[] = self::unwritableJsonLdIssue('jsonLd.' . $key);
                continue;
            }

            if (!is_array($schema) || $schema === []) {
                $issues[] = self::issue('invalid_json_ld_schema', 'warning', 'JSON-LD schema entries should be non-empty arrays, JsonLdSchemaDTO objects, or JSON-LD builders.', 'jsonLd.' . $key);
                continue;
            }

            if (array_is_list($schema)) {
                $issues[] = self::issue('json_ld_invalid_node', 'error', 'Top-level JSON-LD list entries should be non-empty associative nodes.', 'jsonLd.' . $key);
                continue;
            }

            $schema = self::readJsonLdSchema($schema);
            if ($schema === null) {
                $issues[] = self::unwritableJsonLdIssue('jsonLd.' . $key);
                continue;
            }

            self::validateJsonLdContext($issues, $schema, 'jsonLd.' . $key);
            if (self::isJsonLdGraphDocument($schema)) {
                self::validateJsonLdGraph($issues, $schema, 'jsonLd.' . $key);
                continue;
            }

            self::validateJsonLdNode($issues, $schema, 'jsonLd.' . $key);
        }
    }

    /**
     * Without the Schema.org context, the names in the schema have no meaning, so a search engine finds nothing.
     *
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<array-key, mixed> $document
     */
    private static function validateJsonLdContext(array &$issues, array $document, string $field): void
    {
        $context = $document['@context'] ?? null;
        if ($context === null || $context === '' || $context === []) {
            if (self::needsJsonLdContext($document)) {
                $issues[] = self::issue('json_ld_missing_context', 'error', "The JSON-LD schema has no @context, so search engines cannot read it. Add '@context' => 'https://schema.org'.", $field . '.@context');
            }

            return;
        }

        self::validateContextName($issues, $context, $field);
    }

    /**
     * Reports a context that is not Schema.org. A node inside a schema may have its own, which adds to the one around it.
     *
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateContextName(array &$issues, mixed $context, string $field, bool $isInsideContext = false): void
    {
        $names = self::contextNames($context);
        if ($names === [] && $isInsideContext) {
            return;
        }

        foreach ($names as $name) {
            $isUsable = is_string($name)
                ? preg_match('#\A\s*https?://(?:www\.)?schema\.org(?:/.*)?\s*\z#i', $name) === 1
                // An object can define each name itself.
                : is_array($name);
            if ($isUsable) {
                return;
            }
        }

        // The schema and its first node are the same array.
        $issue = self::issue('json_ld_unknown_context', 'warning', 'The @context of the JSON-LD schema is not https://schema.org, so search engines may not read it. Check its spelling.', $field . '.@context');
        if (!in_array($issue, $issues, false)) {
            $issues[] = $issue;
        }
    }

    /**
     * Returns the contexts that define names. An object with only keywords, such as @language, defines none, unless it
     * has a vocabulary.
     *
     * @return list<mixed>
     */
    private static function contextNames(mixed $context): array
    {
        $names = [];
        foreach (is_array($context) && array_is_list($context) ? $context : [$context] as $item) {
            if (is_array($item) && array_filter(array_keys($item), static fn(int|string $key): bool => !str_starts_with((string) $key, '@')) === []) {
                $item = $item['@vocab'] ?? $item['@import'] ?? null;
                if ($item === null) {
                    continue;
                }
            }

            $names[] = $item;
        }

        return $names;
    }

    /**
     * Whether a node uses a short name, such as `name`, that only a context defines. A full URL needs none.
     *
     * @param array<array-key, mixed> $node
     */
    private static function needsJsonLdContext(array $node): bool
    {
        if (($node['@context'] ?? null) !== null && self::contextNames($node['@context']) !== []) {
            return false;
        }

        foreach ($node as $key => $value) {
            if ($key === '@graph' && is_array($value)) {
                foreach (array_is_list($value) ? $value : [$value] as $item) {
                    if (is_array($item) && self::needsJsonLdContext($item)) {
                        return true;
                    }
                }
            }

            foreach ($key === '@type' ? (array) $value : [$key] as $name) {
                if (is_string($name) && !str_starts_with($name, '@') && !str_contains($name, ':')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<array-key, mixed> $document
     */
    private static function validateJsonLdGraph(array &$issues, array $document, string $field): void
    {
        $graph = $document['@graph'] ?? null;
        // JSON-LD 1.1 allows one node object as well as an array of them.
        if (is_array($graph) && self::isJsonLdReference($graph)) {
            return;
        }

        if (is_array($graph) && array_key_exists('@type', $graph)) {
            self::validateJsonLdNode($issues, $graph, $field . '.@graph');
            return;
        }

        if (!is_array($graph) || $graph === [] || !array_is_list($graph)) {
            $issues[] = self::issue('json_ld_invalid_node', 'error', 'JSON-LD @graph should be a typed node or a non-empty numeric list of associative nodes.', $field . '.@graph');
            return;
        }

        foreach ($graph as $key => $node) {
            $nodeField = $field . '.@graph.' . $key;
            if (!is_array($node) || $node === [] || array_is_list($node)) {
                $issues[] = self::issue('json_ld_invalid_node', 'error', 'JSON-LD graph entries should be non-empty associative nodes.', $nodeField);
                continue;
            }

            if (self::isJsonLdReference($node)) {
                continue;
            }

            self::validateJsonLdNode($issues, $node, $nodeField);
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param array<array-key, mixed> $node
     */
    private static function validateJsonLdNode(array &$issues, array $node, string $field, bool $isNested = false): void
    {
        if (isset($node['@context']) && !in_array($node['@context'], ['', []], true)) {
            self::validateContextName($issues, $node['@context'], $field, true);
        }

        $hasValidType = array_key_exists('@type', $node) && self::isValidJsonLdType($node['@type']);
        if (!array_key_exists('@type', $node)) {
            $issues[] = self::missingJsonLdType($field, $isNested);
        } elseif (!self::isValidJsonLdType($node['@type'])) {
            $issues[] = self::issue('json_ld_invalid_type', 'error', 'JSON-LD @type should be a non-empty string or a non-empty numeric list of non-empty strings.', $field . '.@type');
        }

        if (array_key_exists('@value', $node) && !JsonLdSemanticValidator::isValueObject($node)) {
            $issues[] = self::issue('json_ld_invalid_property', 'error', 'Beside @value, a JSON-LD object should hold only @type, @language, @direction, @index, and @context.', $field . '.@value');
        }

        if ($hasValidType) {
            JsonLdSemanticValidator::validate($node, $field, $issues);
        }

        foreach ($node as $key => $value) {
            // A typed node may hold an empty graph.
            if ($key === '@context' || $key === '@type' || ($key === '@graph' && $value === [])) {
                continue;
            }

            if ($key === '@graph') {
                self::validateJsonLdGraph($issues, $node, $field);
                continue;
            }

            // The value of @reverse is a map of properties, not a node.
            if ($key === '@reverse' && is_array($value) && !array_is_list($value)) {
                foreach ($value as $property => $subject) {
                    self::validateJsonLdNestedValue($issues, $subject, $field . '.@reverse.' . $property);
                }

                continue;
            }

            // An empty PHP array may stand for an empty map.
            if ($key === '@reverse' && $value !== [] && (!is_object($value) || self::isNumberedObject($value))) {
                $issues[] = self::issue('json_ld_invalid_property', 'error', 'JSON-LD @reverse should be a map from property names to nodes.', $field . '.@reverse');
                continue;
            }

            self::validateJsonLdNestedValue($issues, $value, $field . '.' . $key);
        }
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateJsonLdNestedValue(array &$issues, mixed $value, string $field): void
    {
        if (self::isNumberedObject($value)) {
            $issues[] = self::missingJsonLdType($field, true);
            return;
        }

        if (!is_array($value) || $value === []) {
            return;
        }

        if (array_is_list($value)) {
            foreach ($value as $key => $item) {
                self::validateJsonLdNestedValue($issues, $item, $field . '.' . $key);
            }

            return;
        }

        if (self::isJsonLdGraphDocument($value)) {
            self::validateJsonLdGraph($issues, $value, $field);
            return;
        }

        $container = JsonLdSemanticValidator::containerKeyword($value);
        if ($container !== null) {
            self::validateJsonLdNestedValue($issues, $value[$container], $field . '.' . $container);
            return;
        }

        if (self::isJsonLdReference($value)) {
            return;
        }

        if (JsonLdSemanticValidator::isValueObject($value)) {
            $type = $value['@type'] ?? null;
            if (array_key_exists('@type', $value) && (!is_string($type) || BlankText::isBlank($type))) {
                $issues[] = self::issue('json_ld_invalid_type', 'error', 'The @type of a JSON-LD @value object should be one non-empty string.', $field . '.@type');
                return;
            }

            if (array_key_exists('@type', $value) && (array_key_exists('@language', $value) || array_key_exists('@direction', $value))) {
                $issues[] = self::issue('json_ld_invalid_type', 'error', 'A JSON-LD @value object should not have an @type together with @language or @direction.', $field . '.@type');
            }

            if ($type !== '@json' && self::isJsonArrayOrObject($value['@value'])) {
                $issues[] = self::issue('json_ld_invalid_property', 'error', 'A JSON-LD @value should be a string, number, boolean, or null, unless its @type is @json.', $field . '.@value');
            }

            return;
        }

        self::validateJsonLdNode($issues, $value, $field, true);
    }

    /**
     * @param array<array-key, mixed> $schema
     * @return array<array-key, mixed>|null Null when json_encode() cannot write the schema.
     */
    private static function readJsonLdSchema(array $schema): ?array
    {
        if (JsonDepth::isTooDeep($schema)) {
            return null;
        }

        $read = [];
        $schema = self::jsonLdArray(ListKeys::reindexAll($schema), $read);

        // The objects are arrays now, so a second count includes their levels.
        return $schema === null || ($read !== [] && JsonDepth::isTooDeep($schema)) ? null : $schema;
    }

    /**
     * Replaces the PHP objects, builders, and schema DTOs in a schema with the arrays that give the same JSON. An empty or
     * numbered object, and another JsonSerializable object, stay as given.
     *
     * @param array<array-key, mixed> $value
     * @param array<int, array{object, array<array-key, mixed>|null}> $read The objects read so far by id, with their content, so each object is read once. The content of a builder or a schema DTO is the only item of its array. Null content means that the read has not finished.
     * @param int $level The level of $value. A builder can give a new builder each time, so only the level stops such a schema.
     * @return array<array-key, mixed>|null Null when an object or array contains itself, or has more levels than json_encode() writes.
     */
    private static function jsonLdArray(array $value, array &$read = [], int $level = 1): ?array
    {
        if ($level > JsonDepth::MAX_LEVELS) {
            return null;
        }

        // A new array, because a write to $value could reach a variable of the caller through a PHP reference.
        $result = [];
        foreach ($value as $key => $item) {
            // json_encode() writes the value of an enum case.
            $result[$key] = $item instanceof \BackedEnum && !$item instanceof \JsonSerializable ? $item->value : $item;
            if (is_array($item)) {
                $content = self::jsonLdArray($item, $read, $level + 1);
            } elseif ($item instanceof JsonLdSchemaDTO || ($item instanceof JsonLdBuilderInterface && $item instanceof \JsonSerializable)) {
                $id = spl_object_id($item);
                if (!array_key_exists($id, $read)) {
                    $read[$id] = [$item, null];
                    try {
                        $form = self::jsonLdSchemaContent($item);
                    } catch (JsonLdBuildException) {
                        return null;
                    }

                    // The form may also be text or another object, so it is read as an item of an array.
                    $form = [$form === $item ? self::jsonProperties($item) : $form];
                    $read[$id] = [$item, JsonDepth::isTooDeep($form) ? null : self::jsonLdArray($form, $read, $level)];
                }

                if ($read[$id][1] === null) {
                    return null;
                }

                $result[$key] = $read[$id][1][0];
                continue;
            } elseif (is_object($item) && self::isJsonArrayOrObject($item)) {
                $id = spl_object_id($item);
                if (!array_key_exists($id, $read)) {
                    // An array with these keys would become a JSON list, so an empty or numbered object stays as given.
                    $properties = self::jsonProperties($item);
                    if (array_is_list($properties)) {
                        continue;
                    }

                    // Keeping the object stops PHP from giving its id to another object.
                    $read[$id] = [$item, null];
                    $read[$id] = [$item, JsonDepth::isTooDeep($properties) ? null : self::jsonLdArray($properties, $read, $level + 1)];
                }

                $content = $read[$id][1];
            } else {
                continue;
            }

            if ($content === null) {
                return null;
            }

            $result[$key] = $content;
        }

        return $result;
    }

    private static function unwritableJsonLdIssue(string $field): SeoValidationIssueDTO
    {
        return self::issue('json_ld_invalid_node', 'error', 'A JSON-LD schema should not have a PHP object or array that contains itself, or more than ' . JsonDepth::MAX_LEVELS . ' levels, because json_encode() cannot write it.', $field);
    }

    /**
     * The public properties, or the entries of an ArrayObject. This runs no code of the object.
     *
     * @return array<array-key, mixed>
     */
    private static function jsonProperties(object $value): array
    {
        if ($value instanceof \Closure) {
            return [];
        }

        // The cast marks the names of private and protected properties with a null byte.
        return array_filter((array) $value, static fn(int|string $name): bool => !str_starts_with((string) $name, "\0"), ARRAY_FILTER_USE_KEY);
    }

    /** A PHP object such as `new ArrayObject(['a'])` becomes the JSON object `{"0": "a"}`, not a list. */
    private static function isNumberedObject(mixed $value): bool
    {
        if (!is_object($value) || !self::isJsonArrayOrObject($value)) {
            return false;
        }

        $properties = self::jsonProperties($value);

        return $properties !== [] && array_is_list($properties);
    }

    /** A backed enum, or an object that chooses its own JSON form, may become a scalar. */
    private static function isJsonArrayOrObject(mixed $value): bool
    {
        return is_array($value) || (is_object($value) && !$value instanceof \JsonSerializable && !$value instanceof \BackedEnum);
    }

    /**
     * With an `@type`, the object that holds `@graph` is also a node with its own properties.
     * With `@value`, it is not a valid object, so it gets the checks of a node.
     *
     * @param array<array-key, mixed> $value
     */
    private static function isJsonLdGraphDocument(array $value): bool
    {
        return array_key_exists('@graph', $value) && !array_key_exists('@type', $value) && !array_key_exists('@value', $value);
    }

    /**
     * A node reference holds only @id, so it needs no @type.
     *
     * @param array<array-key, mixed> $value
     */
    private static function isJsonLdReference(array $value): bool
    {
        return array_keys($value) === ['@id'] && is_string($value['@id']) && !BlankText::isBlank($value['@id']);
    }

    private static function isValidJsonLdType(mixed $type): bool
    {
        if (is_string($type)) {
            return !BlankText::isBlank($type);
        }

        if (!is_array($type) || $type === [] || !array_is_list($type)) {
            return false;
        }

        foreach ($type as $typeValue) {
            if (!is_string($typeValue) || BlankText::isBlank($typeValue)) {
                return false;
            }
        }

        return true;
    }

    /** Google shows some nested nodes without a type in its own examples, so only a node of its own must have one. A node in place of text stays an error. */
    private static function missingJsonLdType(string $field, bool $isNested): SeoValidationIssueDTO
    {
        return $isNested && !JsonLdSemanticValidator::holdsOnlyText($field)
            ? self::issue('json_ld_missing_type', 'warning', 'This JSON-LD node has no @type. Google accepts this only in some places, so add the type.', $field . '.@type')
            : self::issue('json_ld_missing_type', 'error', 'JSON-LD nodes should include a non-empty @type.', $field . '.@type');
    }

    private static function issue(string $code, string $severity, string $message, ?string $field): SeoValidationIssueDTO
    {
        return new SeoValidationIssueDTO($code, $severity, $message, $field);
    }
}
