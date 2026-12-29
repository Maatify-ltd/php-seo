<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Factory;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ProductCode;
use Maatify\Seo\Common\Service\SchemaContext;
use Maatify\Seo\Common\Service\SchemaLiteral;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Builder\HreflangLinkBuilder;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ItemListJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebSiteJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\Builder\SocialPreviewBuilder;
use Maatify\Seo\Social\Factory\SocialImageFactory;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Social\ValueObject\SocialMetaCollection;

/**
 * Builds the metadata, social tags, and schemas of common pages in one call.
 *
 * Every page preset reads the same `$options`, and any other name throws:
 * - `canonicalUrl` (string), or `canonicalBaseUrl` and `canonicalPath` (strings) with `queryParams` (array) and
 *   `allowedQueryParams` (list of names)
 * - `robots` (string, list of strings, or MetaRobotsBuilder)
 * - `crawlerRobots` (array of the same values by crawler, such as `['bingbot' => 'ai-grounding:disallow']`)
 * - `imageUrl` (string), the sharing image; without it, a product or an article uses its own first image
 * - `imageAlt` (string), the text of the sharing image for people who cannot see it
 * - `imageWidth`, `imageHeight` (integers), the size of the sharing image in pixels
 * - `alternateLocales` (list of strings), the other locales of the page, such as `en_US`
 * - `siteName`, `locale`, `openGraphType`, `twitterCard`, `twitterSite`, `twitterCreator` (strings)
 * - `facebookAppId` (string), for Facebook Insights
 * - `hreflang` (array of URLs by language code, such as `['ar' => 'https://example.com/ar']`), the page itself included
 * - `breadcrumbs` (list of arrays with `name` and the full `url`)
 * - `extraSchemas` (list of arrays, JsonLdSchemaDTO objects, or JSON-LD builders). A builder that contains itself throws JsonLdBuildException.
 *
 * An option that is null has no value, the same as one that you leave out. Only `robots` throws for null, because the default allows indexing.
 * An empty string throws.
 * `canonicalUrl` cannot be used with `canonicalBaseUrl`, `canonicalPath`, `queryParams`, or `allowedQueryParams`, unless these are null or an
 * empty array.
 */
final class SeoPagePresetFactory
{
    /**
     * Builds a page of any other kind, with a WebPage schema.
     *
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when the title is blank, or an option is unknown or wrong
     */
    public static function generic(string $title, ?string $description = null, array $options = []): SeoPagePresetOutputDTO
    {
        self::assertTitle($title);
        $options = DomainSeoPresetFactoryHelper::options($options);

        $canonical = self::canonical($options);
        $schemas = [self::webPageSchema($title, $description, $canonical, $options)];

        return self::build($title, $description, $canonical, self::robots($options), $schemas, $options, 'website');
    }

    /**
     * Builds a product page with a Product schema and the `product:*` tags.
     *
     * $product needs `name`. It can have `sku`, `retailerItemId`, `itemGroupId`, `gtin`, `mpn`, `brand`, `category`, `googleProductCategory`,
     * `gender`, `isbn`, `customLabels`, `facebookCondition`, `price`, `currency`, `salePrice`, `salePriceStart`, `salePriceEnd`, `availability`,
     * `condition`, `image`, `aggregateRating`, and `pinterest`. Any other key is ignored.
     * An `image` is a URL, an array with `url` and an optional `alt`, or a list of them.
     * For an optional key, null means no value.
     * A `salePrice` needs `price` and `currency`, and must be lower than `price`.
     *
     * @param array<string, mixed> $product
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function product(string $title, ?string $description, array $product, array $options = []): SeoPagePresetOutputDTO
    {
        self::assertTitle($title);
        $options = DomainSeoPresetFactoryHelper::options($options);
        $product = DomainSeoPresetFactoryHelper::withoutNullRecords($product, 'aggregateRating');

        $canonical = self::canonical($options);
        $builder = (new ProductJsonLdBuilder())->setName(self::requireString($product, 'name', 'product.name'));

        if ($description !== null && !BlankText::isBlank($description)) {
            $builder->setDescription($description);
        }

        if ($canonical !== null && $canonical !== '') {
            $builder->setUrl($canonical);
        }

        if (array_key_exists('sku', $product)) {
            $builder->setSku(self::expectString($product['sku'], 'product.sku'));
        }

        if (isset($product['retailerItemId'])) {
            $builder->setProductID(DomainSeoPresetFactoryHelper::expectString($product['retailerItemId'], 'product.retailerItemId'));
        }

        if (isset($product['itemGroupId'])) {
            $builder->setInProductGroupWithID(DomainSeoPresetFactoryHelper::expectString($product['itemGroupId'], 'product.itemGroupId'));
        }

        if (isset($product['gtin'])) {
            $builder->setGtin(DomainSeoPresetFactoryHelper::expectString($product['gtin'], 'product.gtin'));
        }

        if (isset($product['mpn'])) {
            $builder->setMpn(DomainSeoPresetFactoryHelper::expectString($product['mpn'], 'product.mpn'));
        }

        if (array_key_exists('brand', $product)) {
            $builder->setBrand(self::expectString($product['brand'], 'product.brand'));
        }

        if (array_key_exists('category', $product)) {
            $builder->setCategory(self::expectString($product['category'], 'product.category'));
        }

        if (array_key_exists('currency', $product)) {
            $builder->setCurrency(DomainSeoPresetFactoryHelper::expectCurrency($product['currency'], 'product.currency'));
        }

        if (array_key_exists('price', $product)) {
            $builder->setPrice(DomainSeoPresetFactoryHelper::expectPrice($product['price'], 'product.price'));
        }

        if (array_key_exists('availability', $product)) {
            $builder->setAvailability(DomainSeoPresetFactoryHelper::expectSchemaOrgEnum($product['availability'], ItemAvailabilityEnum::class, 'product.availability'));
        }

        if (array_key_exists('condition', $product)) {
            $builder->setCondition(DomainSeoPresetFactoryHelper::expectSchemaOrgEnum($product['condition'], OfferItemConditionEnum::class, 'product.condition'));
        }

        $sale = DomainSeoPresetFactoryHelper::sale($product);
        $offer = $builder->get('offers');
        if ($sale !== null && is_array($offer)) {
            // Google reads the price that the buyer pays, and the old price beside it.
            $builder->set('offers', array_filter([
                ...$offer,
                'price' => $sale['price'],
                'validFrom' => $sale['start'],
                'priceValidUntil' => $sale['end'],
                'priceSpecification' => [
                    '@type' => 'UnitPriceSpecification',
                    'priceType' => 'https://schema.org/StrikethroughPrice',
                    'price' => $offer['price'] ?? null,
                    'priceCurrency' => $offer['priceCurrency'] ?? null,
                ],
            ], static fn(mixed $value): bool => $value !== null));
        }

        if (isset($product['aggregateRating'])) {
            $rating = self::normalizeRating($product['aggregateRating']);
            if ($rating !== null) {
                $builder->setAggregateRating($rating);
            }
        }

        if (array_key_exists('image', $product)) {
            [$image, $imageAlts] = self::productImages($product['image']);
            $builder->setImage($image);
            $options += ['imageUrl' => is_array($image) ? $image[0] : $image];
            $sharingImageAlt = $imageAlts[self::imageUrlOption($options) ?? ''] ?? null;
            if ($sharingImageAlt !== null) {
                $options += ['imageAlt' => $sharingImageAlt];
            }
        }

        return self::build(
            $title,
            $description,
            $canonical,
            self::robots($options),
            [new JsonLdSchemaDTO($builder->toArray())],
            $options,
            'product',
            product: $product,
        );
    }

    /**
     * Builds a list page with an ItemList schema.
     *
     * @param list<array<string, mixed>|string> $items the full URL of each item, or an array with `url` (or `item`) and an optional `name`
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when the title is blank, a URL is not an absolute HTTP or HTTPS URL, $items holds an option such as
     *   `robots`, or an option is wrong
     */
    public static function category(string $title, ?string $description = null, array $items = [], array $options = []): SeoPagePresetOutputDTO
    {
        self::assertTitle($title);
        $options = DomainSeoPresetFactoryHelper::options($options);

        $canonical = self::canonical($options);
        $builder = (new ItemListJsonLdBuilder())->setName($title);

        if ($description !== null && !BlankText::isBlank($description)) {
            $builder->setDescription($description);
        }

        DomainSeoPresetFactoryHelper::refuseOptionsAsItems($items);
        foreach ($items as $index => $item) {
            $field = "items[{$index}]";
            if (is_string($item)) {
                $builder->addItem(DomainSeoPresetFactoryHelper::expectPageUrl($item, $field));
                continue;
            }

            $item = DomainSeoPresetFactoryHelper::associativeArray($item, $field, 'a string or an associative array');

            $url = DomainSeoPresetFactoryHelper::expectPageUrl($item['url'] ?? $item['item'] ?? null, "{$field}.url");
            $name = isset($item['name']) ? DomainSeoPresetFactoryHelper::expectString($item['name'], "{$field}.name") : null;
            $builder->addItem($url, $name);
        }

        return self::build(
            $title,
            $description,
            $canonical,
            self::robots($options),
            [new JsonLdSchemaDTO($builder->toArray())],
            $options,
            'website',
        );
    }

    /**
     * Builds an article page with its schema and the `article:*` tags.
     *
     * $article needs `author`, a name, and `datePublished`, an ISO 8601 date. It can have `type` (`Article`, which is the default, `BlogPosting`, or
     * `NewsArticle`), `publisher`, `dateModified`, `image`, and `section`. Any other key is ignored.
     * A `publisher` is a name, or an array of Schema.org properties. An `image` is a URL, or a list of URLs. For an optional key,
     * null means no value.
     *
     * @param array<string, mixed> $article
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function article(string $title, ?string $description, array $article, array $options = []): SeoPagePresetOutputDTO
    {
        self::assertTitle($title);
        $options = DomainSeoPresetFactoryHelper::options($options);
        $article = DomainSeoPresetFactoryHelper::withoutNullRecords($article, 'publisher');

        $author = self::requireString($article, 'author', 'article.author');
        $datePublished = DomainSeoPresetFactoryHelper::expectDate($article['datePublished'] ?? null, 'article.datePublished');
        $canonical = self::canonical($options);
        $type = array_key_exists('type', $article)
            ? self::expectString($article['type'], 'article.type')
            : 'Article';

        $builder = match ($type) {
            'Article' => ArticleJsonLdBuilder::article(),
            'BlogPosting' => ArticleJsonLdBuilder::blogPosting(),
            'NewsArticle' => ArticleJsonLdBuilder::newsArticle(),
            default => throw SeoInvalidArgumentException::invalidValue('article.type', "[{$type}] is not one of Article, BlogPosting, NewsArticle. For another type, use generic() with extraSchemas."),
        };
        $builder
            ->setHeadline($title)
            ->setAuthor($author)
            ->setDatePublished($datePublished);

        if ($description !== null && !BlankText::isBlank($description)) {
            $builder->setDescription($description);
        }

        if ($canonical !== null && $canonical !== '') {
            $builder->setUrl($canonical)->setMainEntityOfPage($canonical);
        }

        if (array_key_exists('publisher', $article)) {
            $builder->setPublisher(self::normalizeStringOrAssociativeArray($article['publisher'], 'article.publisher'));
        }

        if (array_key_exists('dateModified', $article)) {
            $builder->setDateModified(DomainSeoPresetFactoryHelper::expectDate($article['dateModified'], 'article.dateModified'));
        }

        if (array_key_exists('image', $article)) {
            $image = self::normalizeImageValue($article['image'], 'article.image');
            $builder->setImage($image);
            $options += ['imageUrl' => is_array($image) ? $image[0] : $image];
        }

        if (array_key_exists('section', $article)) {
            $builder->setArticleSection(self::expectString($article['section'], 'article.section'));
        }

        return self::build(
            $title,
            $description,
            $canonical,
            self::robots($options),
            [new JsonLdSchemaDTO($builder->toArray())],
            $options,
            'article',
            $article,
        );
    }

    /**
     * Builds the home page, with a WebSite schema. Its name is the `siteName` option, or the title without one.
     *
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when the title is blank, or an option is unknown or wrong
     */
    public static function home(string $title, ?string $description = null, array $options = []): SeoPagePresetOutputDTO
    {
        self::assertTitle($title);
        $options = DomainSeoPresetFactoryHelper::options($options);

        $canonical = self::canonical($options);
        $siteName = self::stringOption($options, 'siteName');
        $builder = (new WebSiteJsonLdBuilder())->setName($siteName === null || BlankText::isBlank($siteName) ? $title : $siteName);

        if ($canonical !== null && $canonical !== '') {
            $builder->setUrl($canonical);
        }

        if ($description !== null && !BlankText::isBlank($description)) {
            $builder->setDescription($description);
        }

        return self::build(
            $title,
            $description,
            $canonical,
            self::robots($options),
            [new JsonLdSchemaDTO($builder->toArray())],
            $options,
            'website',
        );
    }

    /**
     * Does the same as generic(), with a BreadcrumbList schema. $breadcrumbs replaces the `breadcrumbs` option.
     *
     * @param list<array{name: string, url: string|null}> $breadcrumbs a null url omits `item`, for the last breadcrumb only
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when the title is blank, or a breadcrumb or an option is wrong
     */
    public static function breadcrumb(string $title, ?string $description, array $breadcrumbs, array $options = []): SeoPagePresetOutputDTO
    {
        $options['breadcrumbs'] = $breadcrumbs;

        return self::generic($title, $description, $options);
    }

    /**
     * @param list<JsonLdSchemaDTO> $baseSchemas
     * @param array<string, mixed> $options
     * @param array<string, mixed> $article the article data, for the `article:*` tags
     * @param array<string, mixed> $product the product data, for the `product:*` and `og:price:*` tags
     */
    private static function build(
        string $title,
        ?string $description,
        ?string $canonical,
        string $robots,
        array $baseSchemas,
        array $options,
        string $defaultOgType,
        array $article = [],
        array $product = [],
    ): SeoPagePresetOutputDTO {
        $schemas = array_merge($baseSchemas, self::breadcrumbSchemas($options), self::extraSchemas($options));
        $socialTags = [];
        [$preview, $moreOpenGraph] = self::social($title, $description, $canonical, $options, $defaultOgType, $article, $product);
        foreach ([...$preview->openGraph()->toCollection()->all(), ...$moreOpenGraph->toCollection()->all(), ...$preview->twitter()->toCollection()->all()] as $tag) {
            // The other head tags also leave out blank values.
            if (!BlankText::isBlank($tag->getContent())) {
                $socialTags[] = $tag;
            }
        }
        $social = new SocialMetaCollection($socialTags);
        $imageUrl = self::imageUrlOption($options);
        $imageAlt = self::stringOption($options, 'imageAlt');
        if ($imageUrl === null) {
            $imageAlt = null;
        }
        $twitterCard = self::twitterCard($options);
        $openGraphType = self::stringOption($options, 'openGraphType') ?? $defaultOgType;

        $hreflangLinks = self::hreflangLinks($options);

        $page = new FluentSeoBuilder();
        foreach (self::crawlerRobots($options) as $crawler => $rules) {
            $page->crawlerRobots($crawler, $rules);
        }

        $meta = $page
            ->title($title)
            ->description($description)
            ->canonical($canonical)
            ->robots($robots)
            ->openGraphTitle($title)
            ->openGraphDescription($description)
            ->openGraphUrl($canonical)
            ->openGraphType($openGraphType)
            ->openGraphImage($imageUrl, DomainSeoPresetFactoryHelper::imageSize($options, 'imageWidth'), DomainSeoPresetFactoryHelper::imageSize($options, 'imageHeight'))
            ->openGraphImageAlt($imageAlt)
            ->openGraphTags($moreOpenGraph)
            ->twitterTitle($title)
            ->twitterDescription($description)
            ->twitterCard($twitterCard)
            ->twitterImage($imageUrl)
            ->twitterImageAlt($imageAlt)
            ->siteName(self::stringOption($options, 'siteName'))
            ->locale(self::stringOption($options, 'locale'))
            ->twitterSite(self::stringOption($options, 'twitterSite'))
            ->twitterCreator(self::stringOption($options, 'twitterCreator'))
            ->withoutSocialDefaults()
            ->buildMetaTags();

        $socialHtml = $social->toHtml();
        $head = (new SeoHeadHtmlRenderer())->renderDto($meta, $schemas, $hreflangLinks);
        $sections = array_filter([$head->metaHtml, $socialHtml, $head->jsonLdHtml], static fn(string $section): bool => $section !== '');

        return new SeoPagePresetOutputDTO(
            metaTags: $meta,
            canonicalUrl: $canonical,
            robots: $robots,
            socialTags: $social->toArray(),
            socialHtml: $socialHtml,
            schemas: $schemas,
            html: implode("\n", $sections),
            hreflangLinks: $hreflangLinks,
        );
    }

    /**
     * @param array<string, mixed> $options
     * @return list<HreflangLinkDTO>
     */
    private static function hreflangLinks(array $options): array
    {
        $links = $options['hreflang'] ?? [];
        if (!is_array($links)) {
            throw SeoInvalidArgumentException::invalidValue('hreflang', "Expected an array such as ['ar' => 'https://example.com/ar'], " . get_debug_type($links) . ' given.');
        }

        /** @var array<int|string, HreflangLinkDTO|array{hreflang?: mixed, url?: mixed}|string> $links */
        return (new HreflangLinkBuilder())->addMany($links, 'hreflang')->all();
    }

    /** @param array<string, mixed> $options */
    private static function canonical(array $options): ?string
    {
        if (array_key_exists('canonicalUrl', $options)) {
            return HttpUrlValidator::requireValidOrBlank(DomainSeoPresetFactoryHelper::expectOption($options['canonicalUrl'], 'canonicalUrl'), 'canonicalUrl');
        }

        if (!array_key_exists('canonicalBaseUrl', $options) && !array_key_exists('canonicalPath', $options)) {
            return null;
        }

        $baseUrl = array_key_exists('canonicalBaseUrl', $options)
            ? DomainSeoPresetFactoryHelper::expectOption($options['canonicalBaseUrl'], 'canonicalBaseUrl')
            : null;

        $builder = new CanonicalUrlBuilder($baseUrl);

        if (array_key_exists('canonicalPath', $options)) {
            $builder->setPath(DomainSeoPresetFactoryHelper::expectOption($options['canonicalPath'], 'canonicalPath'));
        }

        if (array_key_exists('queryParams', $options)) {
            $builder->setQueryParams(self::normalizeQueryParams($options['queryParams']));
        }

        if (array_key_exists('allowedQueryParams', $options)) {
            $builder->preserveQueryParams(self::normalizeStringList($options['allowedQueryParams'], 'allowedQueryParams'));
        }

        return HttpUrlValidator::requireValidOrBlank($builder->build(), 'canonicalBaseUrl and canonicalPath');
    }

    /** @param array<string, mixed> $options */
    private static function robots(array $options): string
    {
        if (!array_key_exists('robots', $options)) {
            return (new MetaRobotsBuilder())->index()->follow()->build();
        }

        // A wrong value must not fall back to the default, because the default allows indexing.
        return self::robotsValue($options['robots'], 'robots');
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, string>
     */
    private static function crawlerRobots(array $options): array
    {
        $crawlers = $options['crawlerRobots'] ?? [];
        if (!is_array($crawlers)) {
            throw SeoInvalidArgumentException::invalidValue('crawlerRobots', "Expected an array such as ['bingbot' => 'ai-grounding:disallow'], " . get_debug_type($crawlers) . ' given.');
        }

        $rules = [];
        foreach ($crawlers as $crawler => $robots) {
            if (is_int($crawler)) {
                throw SeoInvalidArgumentException::invalidValue('crawlerRobots', "Expected the name of a crawler as the key, such as ['bingbot' => 'ai-grounding:disallow'].");
            }
            $rules[$crawler] = self::robotsValue($robots, 'crawlerRobots.' . $crawler);
        }

        return $rules;
    }

    private static function robotsValue(mixed $robots, string $field): string
    {
        if ($robots instanceof MetaRobotsBuilder) {
            return $robots->build();
        }

        if (is_array($robots)) {
            $builder = new MetaRobotsBuilder();
            foreach (self::normalizeStringList($robots, $field) as $directive) {
                $builder->add($directive);
            }

            return $builder->build();
        }

        return DomainSeoPresetFactoryHelper::expectString($robots, $field, 'a string, a list of strings, or a MetaRobotsBuilder');
    }

    /**
     * @param array<string, mixed> $options
     * @param array<string, mixed> $article
     * @param array<string, mixed> $product
     * @return array{SocialPreviewBuilder, OpenGraphBuilder} the usual tags, and the Open Graph tags that MetaTagsDTO has no field for
     */
    private static function social(string $title, ?string $description, ?string $canonical, array $options, string $type, array $article, array $product): array
    {
        $more = new OpenGraphBuilder();
        $social = (new SocialPreviewBuilder())
            ->setTitle($title)
            ->setTwitterCard(self::twitterCard($options));

        if ($description !== null && !BlankText::isBlank($description)) {
            $social->setDescription($description);
        }

        if ($canonical !== null && $canonical !== '') {
            $social->setUrl($canonical);
        }

        $imageUrl = self::imageUrlOption($options);
        if ($imageUrl !== null) {
            $imageAlt = self::stringOption($options, 'imageAlt');
            $social->setImage(new SocialImage(
                $imageUrl,
                width: DomainSeoPresetFactoryHelper::imageSize($options, 'imageWidth'),
                height: DomainSeoPresetFactoryHelper::imageSize($options, 'imageHeight'),
                alt: $imageAlt,
            ));

            // A list of article images holds other crops of one picture, but the images of a product differ.
            [$productImages, $imageAlts] = isset($product['image']) ? self::productImages($product['image']) : [[], []];
            foreach (array_unique((array) $productImages) as $productImage) {
                if ($productImage !== $imageUrl) {
                    $more->addImage(SocialImageFactory::openGraph($productImage, $imageAlts[$productImage] ?? null));
                }
            }
        }

        $siteName = self::stringOption($options, 'siteName');
        if ($siteName !== null) {
            $social->setSiteName($siteName);
        }

        $locale = self::stringOption($options, 'locale');
        if ($locale !== null) {
            $social->setLocale($locale);
        }

        $twitterSite = self::stringOption($options, 'twitterSite');
        if ($twitterSite !== null) {
            $social->setTwitterSite($twitterSite);
        }

        $twitterCreator = self::stringOption($options, 'twitterCreator');
        if ($twitterCreator !== null) {
            $social->setTwitterCreator($twitterCreator);
        }

        if (isset($options['alternateLocales'])) {
            $locales = self::normalizeStringList($options['alternateLocales'], 'alternateLocales');
            $more->setAlternateLocales(array_values(array_diff(array_unique($locales), [self::stringOption($options, 'locale') ?? ''])));
        }

        $openGraphType = self::stringOption($options, 'openGraphType') ?? $type;
        $social->openGraph()->setType($openGraphType);

        if ($openGraphType === 'article') {
            // The author is left out: Open Graph expects a profile URL, and the preset takes a name.
            foreach (['datePublished' => $more->setArticlePublishedTime(...), 'dateModified' => $more->setArticleModifiedTime(...), 'section' => $more->setArticleSection(...)] as $key => $setter) {
                if (array_key_exists($key, $article)) {
                    $setter(self::expectString($article[$key], 'article.' . $key));
                }
            }
        }

        if ($openGraphType === 'product' || $openGraphType === 'og:product') {
            self::addProductTags($more, $product);
        }

        $facebookAppId = self::stringOption($options, 'facebookAppId');
        if ($facebookAppId !== null) {
            $more->setFacebookAppId($facebookAppId);
        }

        return [$social, $more];
    }

    /**
     * Adds the tags of a product. The tags have their own words, so a Schema.org value without one, such as `InStoreOnly`, is left out.
     * A `gtin` or `isbn` that the tags do not accept is left out too. The JSON-LD still has the `gtin`.
     *
     * @param array<string, mixed> $product
     */
    private static function addProductTags(OpenGraphBuilder $openGraph, array $product): void
    {
        $setters = [
            'brand' => $openGraph->setProductBrand(...),
            'retailerItemId' => $openGraph->setProductRetailerItemId(...),
            'itemGroupId' => $openGraph->setProductItemGroupId(...),
            'googleProductCategory' => $openGraph->setProductCategory(...),
            'mpn' => $openGraph->setProductMfrPartNo(...),
        ];
        foreach ($setters as $key => $setter) {
            if (isset($product[$key])) {
                $setter(self::expectString($product[$key], 'product.' . $key));
            }
        }

        $availability = isset($product['availability'])
            ? ItemAvailabilityEnum::from(DomainSeoPresetFactoryHelper::expectSchemaOrgEnum($product['availability'], ItemAvailabilityEnum::class, 'product.availability'))
            : null;
        $availabilityText = match ($availability) {
            ItemAvailabilityEnum::InStock, ItemAvailabilityEnum::LimitedAvailability, ItemAvailabilityEnum::OnlineOnly => 'in stock',
            ItemAvailabilityEnum::OutOfStock, ItemAvailabilityEnum::SoldOut => 'out of stock',
            ItemAvailabilityEnum::PreOrder, ItemAvailabilityEnum::PreSale => 'preorder',
            ItemAvailabilityEnum::BackOrder, ItemAvailabilityEnum::MadeToOrder => 'available for order',
            ItemAvailabilityEnum::Discontinued => 'discontinued',
            ItemAvailabilityEnum::InStoreOnly, ItemAvailabilityEnum::Reserved, null => null,
        };
        if ($availabilityText !== null) {
            $openGraph->setProductAvailability($availabilityText);
        }

        $condition = isset($product['condition'])
            ? OfferItemConditionEnum::from(DomainSeoPresetFactoryHelper::expectSchemaOrgEnum($product['condition'], OfferItemConditionEnum::class, 'product.condition'))
            : null;
        $conditionText = match ($condition) {
            OfferItemConditionEnum::NewCondition => 'new',
            OfferItemConditionEnum::RefurbishedCondition => 'refurbished',
            OfferItemConditionEnum::UsedCondition => 'used',
            OfferItemConditionEnum::DamagedCondition, null => null,
        };
        if (isset($product['facebookCondition'])) {
            $conditionText = self::expectOneOf($product['facebookCondition'], ['new', 'refurbished', 'used', 'used_like_new', 'used_good', 'used_fair', 'open_box_new', 'cpo'], 'product.facebookCondition');
        }
        if ($conditionText !== null) {
            $openGraph->setProductCondition($conditionText);
        }

        if (isset($product['price'], $product['currency'])) {
            $currency = DomainSeoPresetFactoryHelper::expectCurrency($product['currency'], 'product.currency');
            $openGraph->setProductPrice(DomainSeoPresetFactoryHelper::expectPrice($product['price'], 'product.price'), $currency);
            $sale = DomainSeoPresetFactoryHelper::sale($product);
            if ($sale !== null) {
                // The tags have no seconds.
                $date = static fn(?string $value): ?string => $value === null ? null : (new \DateTimeImmutable($value))->format('Y-m-d\TH:iP');
                $openGraph->setProductSalePrice($sale['price'], $currency, $date($sale['start']), $date($sale['end']));
            }
        }

        if (isset($product['gtin']) && is_string($product['gtin']) && ProductCode::isGtin($product['gtin'])) {
            $openGraph->setProductGtin($product['gtin']);
        }

        if (isset($product['gender'])) {
            $openGraph->setProductGender(self::expectOneOf($product['gender'], ['female', 'male', 'unisex'], 'product.gender'));
        }

        if (isset($product['isbn'])) {
            // The tag needs 13 digits, so an older ISBN of 10 characters writes none.
            $isbn = preg_replace('/[\s\p{Pd}]+/u', '', self::expectString($product['isbn'], 'product.isbn'));
            if ($isbn !== null && ProductCode::isIsbn13($isbn)) {
                $openGraph->setProductIsbn($isbn);
            }
        }

        if (isset($product['customLabels'])) {
            $labels = self::normalizeStringList($product['customLabels'], 'product.customLabels');
            if (count($labels) > 5) {
                throw SeoInvalidArgumentException::invalidValue('product.customLabels', 'Expected at most 5 labels.');
            }
            foreach ($labels as $label) {
                if (preg_match('/\A.{1,100}\z/us', $label) !== 1 || BlankText::isBlank($label)) {
                    throw SeoInvalidArgumentException::invalidValue('product.customLabels', 'Expected labels of 1 to 100 characters in UTF-8, and none of only spaces.');
                }
            }
            $openGraph->setProductCustomLabels($labels);
        }

        $rating = isset($product['aggregateRating']) ? self::normalizeRating($product['aggregateRating']) : null;
        // The tag holds only a scale that is a whole number. A database can give it as `5.0`, and a count as `012`.
        $best = $rating['bestRating'] ?? 5;
        $scale = is_numeric($best) ? filter_var((float) $best, FILTER_VALIDATE_INT) : false;
        $count = $rating['ratingCount'] ?? $rating['reviewCount'] ?? null;
        $count = is_string($count) ? filter_var(ltrim($count, '0'), FILTER_VALIDATE_INT) : $count;
        if ($rating !== null && is_numeric($rating['ratingValue']) && is_int($scale) && $scale > 0 && is_int($count)) {
            $openGraph->setProductRating((float) $rating['ratingValue'], $count, $scale);
        }

        if (isset($product['pinterest']) && $product['pinterest'] !== []) {
            self::addPinterestTags($openGraph, DomainSeoPresetFactoryHelper::associativeArray($product['pinterest'], 'product.pinterest'));
        }
    }

    /** @param array<string, mixed> $data */
    private static function addPinterestTags(OpenGraphBuilder $openGraph, array $data): void
    {
        $keys = ['colors', 'expirationTime', 'shippingCountries', 'relatedUrls', 'referencedUrls', 'useSalePrice'];
        $unknown = array_diff(array_keys($data), $keys);
        if ($unknown !== []) {
            throw SeoInvalidArgumentException::invalidValue('product.pinterest', 'Unknown key [' . implode(', ', $unknown) . ']. The keys are ' . implode(', ', $keys) . '.');
        }

        $colors = DomainSeoPresetFactoryHelper::listValue($data['colors'] ?? []);
        if (!is_array($colors) || !array_is_list($colors)) {
            throw SeoInvalidArgumentException::invalidValue('product.pinterest.colors', 'Expected a list of arrays with name, map, and an optional image.');
        }
        foreach ($colors as $index => $color) {
            $field = 'product.pinterest.colors.' . $index;
            $color = DomainSeoPresetFactoryHelper::associativeArray($color, $field);
            $unknown = array_diff(array_keys($color), ['name', 'map', 'image']);
            if ($unknown !== []) {
                throw SeoInvalidArgumentException::invalidValue($field, 'Unknown key [' . implode(', ', $unknown) . ']. The keys are name, map, image.');
            }
            $openGraph->addProductColor(
                self::requireString($color, 'name', $field . '.name'),
                self::requireString($color, 'map', $field . '.map'),
                isset($color['image']) ? DomainSeoPresetFactoryHelper::expectImageUrl($color['image'], $field . '.image') : null,
            );
        }

        if (isset($data['expirationTime'])) {
            $openGraph->setProductExpirationTime(DomainSeoPresetFactoryHelper::expectDate($data['expirationTime'], 'product.pinterest.expirationTime'));
        }
        if (isset($data['shippingCountries'])) {
            $openGraph->setProductShippingCountries(self::normalizeStringList($data['shippingCountries'], 'product.pinterest.shippingCountries'));
        }
        if (isset($data['relatedUrls'])) {
            $openGraph->setProductRelatedUrls(self::normalizeStringList($data['relatedUrls'], 'product.pinterest.relatedUrls'));
        }
        if (isset($data['referencedUrls'])) {
            $openGraph->setProductReferencedUrls(self::normalizeStringList($data['referencedUrls'], 'product.pinterest.referencedUrls'));
        }
        if (isset($data['useSalePrice'])) {
            if (!is_bool($data['useSalePrice'])) {
                throw SeoInvalidArgumentException::invalidValue('product.pinterest.useSalePrice', 'Expected true or false.');
            }
            $openGraph->useSalePriceForPinterest($data['useSalePrice']);
        }
    }

    /** @param non-empty-list<string> $words */
    private static function expectOneOf(mixed $value, array $words, string $field): string
    {
        $word = self::expectString($value, $field);
        if (!in_array($word, $words, true)) {
            throw SeoInvalidArgumentException::invalidValue($field, "[{$word}] is not one of " . implode(', ', $words) . '.');
        }

        return $word;
    }

    /**
     * Reads the images of a product. Each one is a URL, or an array with `url` and `alt`. A repeated image keeps its first text.
     *
     * @return array{string|list<string>, array<string, string>} the URLs, and the text of each URL that has one
     */
    private static function productImages(mixed $value): array
    {
        $alts = [];
        $url = static function (mixed $image) use (&$alts): string {
            if (is_string($image)) {
                return $image;
            }
            if (!is_array($image) || !array_key_exists('url', $image)) {
                throw SeoInvalidArgumentException::invalidValue('product.image', 'Expected each image as a URL, or as an array with [url] and an optional [alt].');
            }

            $url = DomainSeoPresetFactoryHelper::expectImageUrl($image['url'], 'product.image.url');
            $alt = $image['alt'] ?? '';
            if (!is_string($alt)) {
                throw SeoInvalidArgumentException::invalidValue('product.image.alt', 'Expected a string, ' . get_debug_type($alt) . ' given.');
            }
            if (!BlankText::isBlank($alt)) {
                $alts[$url] ??= $alt;
            }

            return $url;
        };
        $value = DomainSeoPresetFactoryHelper::listValue($value);
        $urls = is_array($value) && array_is_list($value) ? array_map($url, $value) : ($value === null ? null : $url($value));

        return [self::normalizeImageValue($urls, 'product.image'), $alts];
    }

    /**
     * The large card needs an image, so a page without one gets the small card, as FluentSeoBuilder does.
     *
     * @param array<string, mixed> $options
     */
    private static function twitterCard(array $options): string
    {
        return self::stringOption($options, 'twitterCard')
            ?? (self::imageUrlOption($options) === null ? 'summary' : 'summary_large_image');
    }

    /** @param array<string, mixed> $options */
    private static function webPageSchema(string $title, ?string $description, ?string $canonical, array $options): JsonLdSchemaDTO
    {
        $builder = (new WebPageJsonLdBuilder())->setName($title);

        if ($description !== null && !BlankText::isBlank($description)) {
            $builder->setDescription($description);
        }

        if ($canonical !== null && $canonical !== '') {
            $builder->setUrl($canonical);
        }

        $imageUrl = self::imageUrlOption($options);
        if ($imageUrl !== null) {
            $builder->setPrimaryImageOfPage($imageUrl);
        }

        return new JsonLdSchemaDTO($builder->toArray());
    }

    /**
     * @param array<string, mixed> $options
     * @return list<JsonLdSchemaDTO>
     */
    private static function breadcrumbSchemas(array $options): array
    {
        if (!array_key_exists('breadcrumbs', $options)) {
            return [];
        }

        $breadcrumbs = DomainSeoPresetFactoryHelper::listValue($options['breadcrumbs']);
        if (!is_array($breadcrumbs) || !array_is_list($breadcrumbs)) {
            throw SeoInvalidArgumentException::invalidValue('breadcrumbs', 'Expected list of arrays with name and url.');
        }

        $builder = new BreadcrumbJsonLdBuilder();
        $lastIndex = count($breadcrumbs) - 1;
        foreach ($breadcrumbs as $index => $item) {
            if (!is_array($item)) {
                throw SeoInvalidArgumentException::invalidValue('breadcrumbs', 'Each breadcrumb must contain non-empty string name and url.');
            }

            $name = $item['name'] ?? null;
            $url = $item['url'] ?? null;
            $isUrlOmitted = $url === null && array_key_exists('url', $item);
            if (!is_string($name) || BlankText::isBlank($name) || (!$isUrlOmitted && (!is_string($url) || $url === ''))) {
                throw SeoInvalidArgumentException::invalidValue('breadcrumbs', 'Each breadcrumb must contain non-empty string name and url. The last url may be null.');
            }

            if ($isUrlOmitted && $index !== $lastIndex) {
                throw SeoInvalidArgumentException::invalidValue('breadcrumbs', 'Only the last breadcrumb may omit its URL.');
            }

            $builder->addItem($name, $url === null ? null : DomainSeoPresetFactoryHelper::expectPageUrl($url, "breadcrumbs[{$index}].url"));
        }

        return [new JsonLdSchemaDTO($builder->toArray())];
    }

    /**
     * @param array<string, mixed> $options
     * @return list<JsonLdSchemaDTO>
     */
    private static function extraSchemas(array $options): array
    {
        if (!array_key_exists('extraSchemas', $options)) {
            return [];
        }

        $extraSchemas = DomainSeoPresetFactoryHelper::listValue($options['extraSchemas']);
        if (!is_array($extraSchemas) || !array_is_list($extraSchemas)) {
            throw SeoInvalidArgumentException::invalidSchemaEntry('extraSchemas');
        }

        $schemas = [];
        foreach ($extraSchemas as $index => $schema) {
            if ($schema instanceof JsonLdSchemaDTO) {
                $schema = $schema->jsonSerialize();
            } elseif ($schema instanceof JsonLdBuilderInterface) {
                $schema = $schema->toArray();
            }

            if (!is_array($schema) || $schema === [] || array_is_list($schema)) {
                throw SeoInvalidArgumentException::invalidSchemaEntry('extraSchemas[' . $index . ']');
            }

            $schemas[] = new JsonLdSchemaDTO(SchemaContext::add(self::normalizeAssociativeArray($schema, 'extraSchemas[' . $index . ']')));
        }

        return $schemas;
    }

    private static function assertTitle(string $title): void
    {
        if (BlankText::isBlank($title)) {
            throw SeoInvalidArgumentException::emptyField('title');
        }
    }

    /** @param array<string, mixed> $data */
    private static function requireString(array $data, string $key, string $field): string
    {
        if (!array_key_exists($key, $data)) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        return self::expectString($data[$key], $field);
    }

    private static function expectString(mixed $value, string $field): string
    {
        return DomainSeoPresetFactoryHelper::expectString($value, $field);
    }

    /** @param array<string, mixed> $options */
    private static function stringOption(array $options, string $key): ?string
    {
        if (!array_key_exists($key, $options)) {
            return null;
        }

        return DomainSeoPresetFactoryHelper::expectOption($options[$key], $key);
    }

    /**
     * Returns the sharing image without the spaces around its URL, or null when there is none.
     *
     * @param array<string, mixed> $options
     */
    private static function imageUrlOption(array $options): ?string
    {
        $imageUrl = self::stringOption($options, 'imageUrl');

        return $imageUrl === null || BlankText::isBlank($imageUrl) ? null : DomainSeoPresetFactoryHelper::expectImageUrl($imageUrl, 'imageUrl');
    }

    /**
     * Returns null for a product without ratings.
     *
     * @return array<string, mixed>|null
     */
    private static function normalizeRating(mixed $value): ?array
    {
        $rating = DomainSeoPresetFactoryHelper::associativeArray($value, 'product.aggregateRating');
        $counts = [];
        foreach (['reviewCount', 'ratingCount'] as $key) {
            if (isset($rating[$key])) {
                $counts[$key] = self::expectCount($rating[$key], 'product.aggregateRating.' . $key);
            }
            unset($rating[$key]);
        }

        // Google shows no rating without a value and a count.
        if ($counts === []) {
            throw SeoInvalidArgumentException::invalidValue('product.aggregateRating', 'Expected ratingValue, and reviewCount or ratingCount.');
        }

        $counts = array_filter($counts, static fn(int|string $count): bool => (int) $count !== 0);
        if ($counts === []) {
            return null;
        }

        $ratingValue = $rating['ratingValue'] ?? null;
        if (is_string($ratingValue) ? !SchemaLiteral::isPrice($ratingValue) : !(is_int($ratingValue) || (is_float($ratingValue) && is_finite($ratingValue))) || $ratingValue < 0) {
            throw SeoInvalidArgumentException::invalidValue('product.aggregateRating.ratingValue', 'Expected a number from 0 up, such as 4.5, with a dot.');
        }

        // The scale that Google and JsonLdSemanticValidator use without these two keys.
        foreach (['bestRating', 'worstRating'] as $key) {
            if (isset($rating[$key]) && !is_numeric($rating[$key])) {
                throw SeoInvalidArgumentException::invalidValue('product.aggregateRating.' . $key, 'Expected a number such as 5.');
            }
        }
        $best = $rating['bestRating'] ?? 5;
        $worst = $rating['worstRating'] ?? 1;
        if ($ratingValue > $best || $ratingValue < $worst) {
            throw SeoInvalidArgumentException::invalidValue('product.aggregateRating.ratingValue', "[{$ratingValue}] is outside the rating scale. Without bestRating and worstRating, the scale is 1 to 5. Pass the scale of your rating, such as bestRating 100 and worstRating 0.");
        }

        return ['@type' => 'AggregateRating'] + $rating + $counts;
    }

    private static function expectCount(mixed $value, string $field): int|string
    {
        if ((is_int($value) && $value >= 0) || (is_string($value) && preg_match('/\A\d+\z/', $value) === 1)) {
            return $value;
        }

        throw SeoInvalidArgumentException::invalidValue($field, 'Expected a whole number such as 12.');
    }

    /** @return string|list<string> */
    private static function normalizeImageValue(mixed $value, string $field): string|array
    {
        if ($value === null || is_string($value)) {
            return DomainSeoPresetFactoryHelper::expectImageUrl($value, $field);
        }

        $images = self::normalizeStringList($value, $field);
        if ($images === []) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected at least one image URL.');
        }

        return array_map(static fn(string $image): string => DomainSeoPresetFactoryHelper::expectImageUrl($image, $field), $images);
    }

    /** @return string|array<string, mixed> */
    private static function normalizeStringOrAssociativeArray(mixed $value, string $field): string|array
    {
        if (is_string($value)) {
            if (BlankText::isBlank($value)) {
                throw SeoInvalidArgumentException::emptyField($field);
            }

            return $value;
        }

        if (!is_array($value) || $value === [] || array_is_list($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected non-empty string or associative array.');
        }

        return self::normalizeAssociativeArray($value, $field);
    }

    /** @return array<string, mixed> */
    private static function normalizeAssociativeArray(mixed $value, string $field): array
    {
        if (!is_array($value) || $value === [] || array_is_list($value)) {
            throw SeoInvalidArgumentException::invalidSchemaEntry($field);
        }

        $normalized = [];
        foreach ($value as $key => $item) {
            if (!is_string($key) || $key === '') {
                throw SeoInvalidArgumentException::invalidValue($field, 'Expected associative array with non-empty string keys.');
            }

            $normalized[$key] = $item;
        }

        return $normalized;
    }

    /** @return list<string> */
    private static function normalizeStringList(mixed $value, string $field): array
    {
        $value = DomainSeoPresetFactoryHelper::listValue($value);
        if (!is_array($value) || !array_is_list($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected a list of strings.');
        }

        $normalized = [];
        foreach ($value as $item) {
            if (!is_string($item) || $item === '') {
                throw SeoInvalidArgumentException::invalidValue($field, 'Expected a list of non-empty strings.');
            }

            $normalized[] = $item;
        }

        return $normalized;
    }

    /** @return array<string, string|int|float|bool|null> */
    private static function normalizeQueryParams(mixed $value): array
    {
        if (!is_array($value)) {
            throw SeoInvalidArgumentException::invalidValue('queryParams', 'Expected associative query parameter array.');
        }

        if ($value === []) {
            return [];
        }

        if (array_is_list($value)) {
            throw SeoInvalidArgumentException::invalidValue('queryParams', 'Expected associative query parameter array.');
        }

        $normalized = [];
        foreach ($value as $key => $item) {
            if (!is_string($key) || $key === '') {
                throw SeoInvalidArgumentException::invalidValue('queryParams', 'Expected non-empty string query parameter names.');
            }

            if (!is_string($item) && !is_int($item) && !is_float($item) && !is_bool($item) && $item !== null) {
                throw SeoInvalidArgumentException::invalidValue('queryParams', 'Expected scalar string, integer, float, boolean, or null values.');
            }

            $normalized[$key] = $item;
        }

        return $normalized;
    }
}
