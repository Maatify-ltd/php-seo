<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Builder;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ImageSize;
use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\Common\Service\SchemaContext;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Builder\HreflangLinkBuilder;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\JsonLd\Adapter\Spatie\SpatieSchemaAdapter;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\DTO\SeoHeadHtmlDTO;
use Maatify\Seo\Page\DTO\SeoPagePayloadDTO;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;

/**
 * Collects the metadata of one page and renders its head tags.
 *
 * The Open Graph and Twitter values are optional. A value that is not set, or that is null, comes from the page:
 * its title, description, and canonical URL. An empty string leaves the tag out, and withoutSocialDefaults() leaves out
 * every value that you did not set.
 */
final class FluentSeoBuilder
{
    private ?string $title = null;
    private ?string $description = null;
    private ?string $canonicalUrl = null;
    private string $robots = 'index,follow';
    private ?string $openGraphTitle = null;
    private ?string $openGraphDescription = null;
    private ?string $openGraphType = null;
    private ?string $openGraphUrl = null;
    private ?string $openGraphImage = null;
    private ?int $openGraphImageWidth = null;
    private ?int $openGraphImageHeight = null;
    private ?string $twitterCard = null;
    private ?string $twitterTitle = null;
    private ?string $twitterDescription = null;
    private ?string $twitterImage = null;
    private ?string $openGraphSiteName = null;
    private ?string $openGraphLocale = null;
    private ?string $openGraphImageAlt = null;
    private ?string $twitterSite = null;
    private ?string $twitterCreator = null;
    private ?string $twitterImageAlt = null;
    private ?string $faviconUrl = null;
    private bool $useSocialDefaults = true;

    /** @var list<array{name: string, content: string}> */
    private array $siteVerifications = [];

    /** @var list<array{name: string, content: string}> */
    private array $openGraphTags = [];

    /** @var array<string, array{name: string, content: string}> */
    private array $crawlerRobots = [];

    /** @var list<JsonLdSchemaDTO> */
    private array $schemas = [];

    /** @var array<string, HreflangLinkDTO> */
    private array $hreflangLinks = [];

    /** Sets the title of the page, which the social tags also use by default. Throws SeoInvalidArgumentException when it is blank. */
    public function title(string $title): self
    {
        if (BlankText::isBlank($title)) {
            throw SeoInvalidArgumentException::emptyField('title');
        }

        $this->title = $title;

        return $this;
    }

    /** Sets the description, which the social tags also use by default. Null and a blank text give no tag. */
    public function description(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Null and a blank string leave out the canonical URL.
     *
     * @throws SeoInvalidArgumentException When the value is not a valid absolute HTTP or HTTPS URL.
     */
    public function canonical(?string $canonicalUrl): self
    {
        $canonicalUrl = $canonicalUrl === null ? null : BlankText::trimUrl($canonicalUrl);
        if ($canonicalUrl !== null && $canonicalUrl !== '' && !HttpUrlValidator::isValid($canonicalUrl)) {
            throw SeoInvalidArgumentException::invalidUrl($canonicalUrl, 'the canonical URL must be a valid absolute HTTP or HTTPS URL. CanonicalUrlBuilder can join a base URL and a path.');
        }

        $this->canonicalUrl = $canonicalUrl;

        return $this;
    }

    /** Sets the rules for every crawler, such as `noindex, follow`. Throws SeoInvalidArgumentException when there is no rule. */
    public function robots(string|MetaRobotsBuilder $robots): self
    {
        $robots = (string) $robots;
        if (BlankText::isBlank($robots)) {
            throw SeoInvalidArgumentException::emptyField('robots');
        }

        $this->robots = $robots;

        return $this;
    }

    /**
     * Adds rules that only one crawler follows, such as `crawlerRobots('bingbot', 'ai-grounding:disallow')`. They add to
     * the rules of `robots()`, which every crawler reads. A second call for the same crawler replaces the first.
     * To keep a page out of Yandex only, also call `robots()` with a text without `index` and `follow`, such as `max-image-preview:large`.
     *
     * @param string $crawler the name of the crawler, such as `bingbot` or `googlebot`
     *
     * @throws SeoInvalidArgumentException when a value is blank, or the name is `robots` or holds characters other than letters, digits, "-", and "_"
     */
    public function crawlerRobots(string $crawler, string|MetaRobotsBuilder $robots): self
    {
        $robots = (string) $robots;
        if (BlankText::isBlank($robots)) {
            throw SeoInvalidArgumentException::emptyField('crawlerRobots');
        }
        if (preg_match('/\A[A-Za-z0-9_-]+\z/', $crawler) !== 1 || strtolower($crawler) === 'robots') {
            throw SeoInvalidArgumentException::invalidValue('crawler', 'Expected the name of one crawler, such as bingbot. For every crawler, call robots().');
        }

        $this->crawlerRobots[strtolower($crawler)] = ['name' => $crawler, 'content' => $robots];

        return $this;
    }

    /** Keeps the page out of search results. It replaces the value of robots(). For more rules, use robots('noindex, nofollow'). */
    public function noIndex(): self
    {
        return $this->robots('noindex');
    }

    /** By default, null uses the title of the page, and an empty string leaves the tag out. */
    public function openGraphTitle(?string $title): self
    {
        $this->openGraphTitle = $title;

        return $this;
    }

    /** By default, null uses the description of the page, and an empty string leaves the tag out. */
    public function openGraphDescription(?string $description): self
    {
        $this->openGraphDescription = $description;

        return $this;
    }

    /** By default, null uses `website`, and an empty string leaves the tag out. */
    public function openGraphType(?string $type): self
    {
        $this->openGraphType = $type;

        return $this;
    }

    /**
     * By default, null uses the canonical URL of the page, and an empty string leaves the tag out.
     *
     * @throws SeoInvalidArgumentException When another value is not a valid absolute HTTP or HTTPS URL.
     */
    public function openGraphUrl(?string $url): self
    {
        $this->openGraphUrl = HttpUrlValidator::requireValidOrBlank($url, 'openGraphUrl');

        return $this;
    }

    /**
     * Sets the sharing image. With its width and height in pixels, Facebook can show it on the first share.
     * Null and an empty string give no image, and its size and text are then left out too.
     *
     * @throws SeoInvalidArgumentException When another value is not a valid absolute HTTP or HTTPS URL, or a size is below 1.
     */
    public function openGraphImage(?string $image, ?int $width = null, ?int $height = null): self
    {
        ImageSize::requirePositive($width, 'width');
        ImageSize::requirePositive($height, 'height');
        $this->openGraphImage = HttpUrlValidator::requireValidOrBlank($image, 'openGraphImage');
        $this->openGraphImageWidth = $width;
        $this->openGraphImageHeight = $height;

        return $this;
    }

    /** By default, null uses `summary_large_image` with an image and `summary` without one. An empty string leaves the tag out. */
    public function twitterCard(?string $card): self
    {
        $this->twitterCard = $card;

        return $this;
    }

    /** By default, null uses the Open Graph title, then the title of the page. An empty string leaves the tag out. */
    public function twitterTitle(?string $title): self
    {
        $this->twitterTitle = $title;

        return $this;
    }

    /** By default, null uses the Open Graph description, then the description of the page. An empty string leaves the tag out. */
    public function twitterDescription(?string $description): self
    {
        $this->twitterDescription = $description;

        return $this;
    }

    /**
     * By default, null uses the Open Graph image, and an empty string leaves the tag out.
     *
     * @throws SeoInvalidArgumentException When another value is not a valid absolute HTTP or HTTPS URL.
     */
    public function twitterImage(?string $image): self
    {
        $this->twitterImage = HttpUrlValidator::requireValidOrBlank($image, 'twitterImage');

        return $this;
    }

    /** Writes `og:site_name`, the name of the whole site. */
    public function siteName(?string $name): self
    {
        $this->openGraphSiteName = $name;

        return $this;
    }

    /** Writes `og:locale`, the language and country of the page, such as `ar_EG`. */
    public function locale(?string $locale): self
    {
        $this->openGraphLocale = $locale;

        return $this;
    }

    /** Describes the sharing image for people who cannot see it. */
    public function openGraphImageAlt(?string $alt): self
    {
        $this->openGraphImageAlt = $alt;

        return $this;
    }

    /** Writes the account of the site, such as `@example`. */
    public function twitterSite(?string $account): self
    {
        $this->twitterSite = $account;

        return $this;
    }

    /** Writes the account of the author, such as `@example`. */
    public function twitterCreator(?string $account): self
    {
        $this->twitterCreator = $account;

        return $this;
    }

    /** Describes the Twitter image. Without it, the image that comes from Open Graph keeps its text. */
    public function twitterImageAlt(?string $alt): self
    {
        $this->twitterImageAlt = $alt;

        return $this;
    }

    /**
     * Adds the Open Graph tags that have no method here, such as the product, article, and video tags, `fb:app_id`, and more images.
     * The first image belongs in openGraphImage(), because the Twitter tags and the validators read only that one.
     * An image with the same URL is left out here. The tags are read here, and a second call replaces them.
     *
     * @throws SeoInvalidArgumentException for a text tag that has a method here, because the page would have it twice
     */
    public function openGraphTags(OpenGraphBuilder $tags): self
    {
        $list = [];
        foreach ($tags->toArray() as $tag) {
            if (in_array($tag['name'], ['og:title', 'og:description', 'og:type', 'og:url', 'og:site_name', 'og:locale'], true)) {
                throw SeoInvalidArgumentException::invalidValue('openGraphTags', "Set [{$tag['name']}] with the method of FluentSeoBuilder, not here.");
            }
            $list[] = ['name' => $tag['name'], 'content' => $tag['content']];
        }
        $this->openGraphTags = $list;

        return $this;
    }

    /** Writes the icon of the site. The URL can be a path, such as `/favicon.ico`. Google reads it from the home page. */
    public function favicon(?string $url): self
    {
        $this->faviconUrl = $url === null ? null : BlankText::trimUrl($url);

        return $this;
    }

    /**
     * Writes a tag that proves to a search engine that you own the site, such as `google-site-verification` or `msvalidate.01`.
     * A second token for the same name is added, because each owner of a site has their own.
     *
     * @param string $token only the `content` value of the tag that the search engine gives you
     * @throws SeoInvalidArgumentException when a value is blank, or holds "<", ">", or a double quote, as a whole tag does
     */
    public function siteVerification(string $name, string $token): self
    {
        $tag = ['name' => BlankText::trimUrl($name), 'content' => BlankText::trimUrl($token)];
        foreach (['name' => $tag['name'], 'token' => $tag['content']] as $field => $value) {
            if ($value === '') {
                throw SeoInvalidArgumentException::emptyField($field);
            }
            if (strpbrk($value, '<>"') !== false) {
                throw SeoInvalidArgumentException::invalidValue($field, 'must be only the value, not the whole tag.');
            }
        }

        if (!in_array($tag, $this->siteVerifications, true)) {
            $this->siteVerifications[] = $tag;
        }

        return $this;
    }

    /**
     * Adds one language version of the page, such as `ar-EG`, or `x-default` for visitors of any other language.
     * A second URL for the same code replaces the first. Google expects the page itself among its versions.
     *
     * @throws SeoInvalidArgumentException when the code is not a language code or `x-default`, or the URL is not an absolute HTTP or HTTPS URL
     */
    public function hreflang(string $hreflang, string $url): self
    {
        $link = new HreflangLinkDTO($hreflang, $url);
        $this->hreflangLinks[$link->hreflang] = $link;

        return $this;
    }

    /**
     * Adds several language versions. A code that an earlier call added gets the new URL. When this array has a code twice, its first URL stays.
     *
     * @param array<int|string, HreflangLinkDTO|array{hreflang?: mixed, url?: mixed}|string> $links such as `['ar' => 'https://…']`
     * @throws SeoInvalidArgumentException with the position of the wrong link
     */
    public function hreflangLinks(array $links): self
    {
        foreach ((new HreflangLinkBuilder())->addMany($links)->all() as $link) {
            $this->hreflangLinks[$link->hreflang] = $link;
        }

        return $this;
    }

    /**
     * Writes only the Open Graph and Twitter values that you set, for example when another builder writes these tags.
     * Then null leaves a tag out, and the social tags do not use the title, description, or canonical URL of the page.
     */
    public function withoutSocialDefaults(): self
    {
        $this->useSocialDefaults = false;

        return $this;
    }

    /**
     * Adds one schema. A builder is read here, so a later change to it has no effect on the page.
     * A schema without `@context` gets the one of Schema.org.
     *
     * @param array<string, mixed>|JsonLdSchemaDTO|JsonLdBuilderInterface $schema
     * @throws SeoInvalidArgumentException when the schema is an empty array or a list
     * @throws JsonLdBuildException when a builder contains itself or has more than 512 levels
     */
    public function schema(JsonLdSchemaDTO|JsonLdBuilderInterface|array $schema): self
    {
        $this->schemas[] = $this->normalizeSchema($schema, 'schema');

        return $this;
    }

    /**
     * Adds a schema object of the optional `spatie/schema-org` package.
     *
     * @throws SeoInvalidArgumentException when the object cannot be read as a schema
     */
    public function spatieSchema(object $schema, ?SpatieSchemaAdapter $adapter = null): self
    {
        $this->schemas[] = ($adapter ?? new SpatieSchemaAdapter())->toJsonLdSchemaDTO($schema);

        return $this;
    }

    /**
     * Adds several schemas. For one schema, use schema().
     *
     * @param array<mixed> $schemas a list of the values that schema() accepts
     * @throws SeoInvalidArgumentException when the array has string keys, or an entry is not a schema
     * @throws JsonLdBuildException when a builder contains itself or has more than 512 levels
     */
    public function schemas(array $schemas): self
    {
        $schemas = ListKeys::reindex($schemas);
        if (!array_is_list($schemas)) {
            throw SeoInvalidArgumentException::invalidSchemaEntry('schemas', 'a list of schemas. For one schema, use schema()');
        }

        foreach ($schemas as $index => $schema) {
            $this->schemas[] = $this->normalizeSchema($schema, 'schemas[' . $index . ']');
        }

        return $this;
    }

    /** Removes every JSON-LD schema that was added before. */
    public function clearSchemas(): self
    {
        $this->schemas = [];

        return $this;
    }

    /**
     * Returns the values of the page as a DTO, with the social defaults filled in, unless you called withoutSocialDefaults().
     *
     * @throws SeoInvalidArgumentException when the page has no title
     */
    public function buildMetaTags(): MetaTagsDTO
    {
        $title = $this->requiredTitle();
        $openGraphTitle = $this->openGraphTitle;
        $openGraphDescription = $this->openGraphDescription;
        $openGraphUrl = $this->openGraphUrl;
        $openGraphType = $this->openGraphType;
        $twitterCard = $this->twitterCard;
        $twitterTitle = $this->twitterTitle;
        $twitterDescription = $this->twitterDescription;
        $twitterImage = $this->twitterImage;
        $twitterImageAlt = $this->twitterImageAlt;

        if ($this->useSocialDefaults) {
            $twitterTitle ??= self::firstFilled($openGraphTitle, $title);
            $twitterDescription ??= self::firstFilled($openGraphDescription, $this->description);
            // The text belongs to the Open Graph image, so another Twitter image does not take it.
            $twitterImageAlt ??= $twitterImage === null || $twitterImage === $this->openGraphImage ? $this->openGraphImageAlt : null;
            $twitterImage ??= $this->openGraphImage;
            $twitterCard ??= self::firstFilled($twitterImage) === null ? 'summary' : 'summary_large_image';
            $openGraphTitle ??= $title;
            $openGraphDescription ??= $this->description;
            $openGraphUrl ??= $this->canonicalUrl;
            $openGraphType ??= 'website';
        }

        // A text without an image describes nothing. X also uses the Open Graph image when it has no image of its own.
        $hasOpenGraphImage = self::firstFilled($this->openGraphImage) !== null;
        $hasTwitterImage = $hasOpenGraphImage || self::firstFilled($twitterImage) !== null;

        return new MetaTagsDTO(
            title: $title,
            description: $this->description,
            canonicalUrl: $this->canonicalUrl,
            robots: $this->robots,
            openGraphTitle: $openGraphTitle,
            openGraphDescription: $openGraphDescription,
            openGraphUrl: $openGraphUrl,
            twitterTitle: $twitterTitle,
            twitterDescription: $twitterDescription,
            openGraphType: $openGraphType,
            openGraphImage: $this->openGraphImage,
            twitterCard: $twitterCard,
            twitterImage: $twitterImage,
            openGraphSiteName: $this->openGraphSiteName,
            openGraphLocale: $this->openGraphLocale,
            openGraphImageAlt: $hasOpenGraphImage ? $this->openGraphImageAlt : null,
            twitterSite: $this->twitterSite,
            twitterCreator: $this->twitterCreator,
            twitterImageAlt: $hasTwitterImage ? $twitterImageAlt : null,
            faviconUrl: $this->faviconUrl,
            siteVerifications: $this->siteVerifications,
            openGraphImageWidth: $hasOpenGraphImage ? $this->openGraphImageWidth : null,
            openGraphImageHeight: $hasOpenGraphImage ? $this->openGraphImageHeight : null,
            openGraphTags: $this->openGraphTagsWithoutMainImage(),
            crawlerRobots: array_values($this->crawlerRobots),
        );
    }

    /**
     * Returns the metadata, the schemas, and the hreflang links of the page together, without HTML.
     *
     * @throws SeoInvalidArgumentException when the page has no title
     */
    public function buildPayload(): SeoPagePayloadDTO
    {
        return new SeoPagePayloadDTO($this->buildMetaTags(), $this->schemas, hreflangLinks: array_values($this->hreflangLinks));
    }

    /**
     * Returns the whole head as one string. It is already escaped, so print it as it is.
     *
     * @throws SeoInvalidArgumentException when the page has no title
     * @throws JsonLdBuildException when a schema holds a value that JSON cannot represent
     */
    public function render(SeoHeadHtmlRenderer $renderer = new SeoHeadHtmlRenderer()): string
    {
        return $renderer->renderPayload($this->buildPayload());
    }

    /**
     * Returns each section of the head on its own, for a template that prints them in different places.
     *
     * @throws SeoInvalidArgumentException when the page has no title
     * @throws JsonLdBuildException when a schema holds a value that JSON cannot represent
     */
    public function renderDto(SeoHeadHtmlRenderer $renderer = new SeoHeadHtmlRenderer()): SeoHeadHtmlDTO
    {
        return $renderer->renderPayloadDto($this->buildPayload());
    }

    /** Twitter follows a custom Open Graph text, but not an Open Graph tag that is left out. */
    private static function firstFilled(?string ...$values): ?string
    {
        foreach ($values as $value) {
            if ($value !== null && !BlankText::isBlank($value)) {
                return $value;
            }
        }

        return null;
    }

    /** @return list<array{name: string, content: string}> */
    private function openGraphTagsWithoutMainImage(): array
    {
        $tags = [];
        $isMainImage = false;
        foreach ($this->openGraphTags as $tag) {
            // The size and text of an image follow its URL.
            $isMainImage = $tag['name'] === 'og:image' ? $tag['content'] === $this->openGraphImage : $isMainImage && str_starts_with($tag['name'], 'og:image:');
            if (!$isMainImage) {
                $tags[] = $tag;
            }
        }

        return $tags;
    }

    private function requiredTitle(): string
    {
        if ($this->title === null || $this->title === '') {
            throw SeoInvalidArgumentException::emptyField('title');
        }

        return $this->title;
    }

    private function normalizeSchema(mixed $schema, string $field): JsonLdSchemaDTO
    {
        if ($schema instanceof JsonLdSchemaDTO) {
            $schema = $schema->jsonSerialize();
        } elseif ($schema instanceof JsonLdBuilderInterface) {
            $schema = $schema->toArray();
        }

        if (!is_array($schema) || $schema === [] || array_is_list($schema)) {
            throw SeoInvalidArgumentException::invalidSchemaEntry($field);
        }

        /** @var array<string, mixed> $schema */
        return new JsonLdSchemaDTO(SchemaContext::add($schema));
    }
}
