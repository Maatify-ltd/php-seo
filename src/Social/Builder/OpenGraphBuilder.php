<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\Builder;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ProductCode;
use Maatify\Seo\Common\Service\ReadableText;
use Maatify\Seo\Common\Service\SchemaLiteral;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Social\ValueObject\SocialAudio;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Social\ValueObject\SocialMetaCollection;
use Maatify\Seo\Social\ValueObject\SocialMetaRenderOutput;
use Maatify\Seo\Social\ValueObject\SocialMetaTag;
use Maatify\Seo\Social\ValueObject\SocialVideo;

/** Builds the Open Graph tags of a page, apart from the rest of its head. */
final class OpenGraphBuilder
{
    /** The colors that Pinterest knows, for addProductColor(). */
    public const PRODUCT_COLORS = [
        'beige', 'black', 'blue', 'bronze', 'brown', 'gold', 'green', 'gray', 'metallic', 'multicolored', 'off-white', 'orange',
        'pink', 'purple', 'red', 'silver', 'transparent', 'turquoise', 'white', 'yellow',
    ];

    private ?string $title = null;
    private ?string $description = null;
    private ?string $type = null;
    private ?string $url = null;
    private ?string $siteName = null;
    private ?string $locale = null;
    /** @var list<string> */
    private array $alternateLocales = [];

    private ?string $determiner = null;

    /** @var list<SocialAudio> */
    private array $audio = [];

    /** @var list<SocialVideo> */
    private array $videos = [];

    /** @var list<SocialImage> */
    private array $images = [];

    private ?string $articlePublishedTime = null;
    private ?string $articleModifiedTime = null;
    private ?string $articleExpirationTime = null;
    private ?string $articleSection = null;

    /** @var list<string> */
    private array $articleAuthors = [];

    /** @var list<string> */
    private array $articleTags = [];

    private ?string $productBrand = null;
    private ?string $productAvailability = null;
    private ?string $productCondition = null;
    private ?string $productPriceAmount = null;
    private ?string $productPriceCurrency = null;
    private ?string $productRetailerItemId = null;
    private ?string $productSalePriceAmount = null;
    private ?string $productSalePriceCurrency = null;
    private ?string $productSaleStart = null;
    private ?string $productSaleEnd = null;
    private ?string $productItemGroupId = null;
    private ?string $productGtin = null;
    private ?string $productCategory = null;
    private ?string $productMfrPartNo = null;
    private ?string $productGender = null;
    private ?string $productIsbn = null;

    /** @var list<string> */
    private array $productCustomLabels = [];
    private ?string $facebookAppId = null;

    /** @var array{value: string, scale: string, count: string}|null */
    private ?array $productRating = null;

    /** @var list<array{name: string, map: string, image: string|null}> */
    private array $productColors = [];
    private ?string $productExpirationTime = null;

    /** @var list<string> */
    private array $productShippingCountries = [];

    /** @var list<string> */
    private array $productRelatedUrls = [];

    /** @var list<string> */
    private array $productReferencedUrls = [];
    private bool $isSalePriceForPinterest = false;

    public function __construct() {}

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Sets the URL of the page. A blank text leaves the tag out.
     *
     * @throws SeoInvalidArgumentException When another value is not a valid absolute HTTP or HTTPS URL.
     */
    public function setUrl(string $url): static
    {
        $this->url = HttpUrlValidator::requireValidOrBlank($url, 'og:url');

        return $this;
    }

    public function setSiteName(string $siteName): static
    {
        $this->siteName = $siteName;

        return $this;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    /**
     * Replaces the earlier list.
     *
     * @param list<string> $locales other locales the page is available in, such as `fr_FR`
     * @throws SeoInvalidArgumentException When an entry is not a string.
     */
    public function setAlternateLocales(array $locales): static
    {
        $this->alternateLocales = self::textList($locales, 'alternate locales');

        return $this;
    }

    /** @param string $determiner the word before the title in a sentence, such as `the`; it is not checked */
    public function setDeterminer(string $determiner): static
    {
        $this->determiner = $determiner;

        return $this;
    }

    /**
     * Replaces every audio file that was set before.
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function setAudio(string|SocialAudio $audio): static
    {
        $this->audio = [];

        return $this->addAudio($audio);
    }

    /**
     * Adds one more audio file after the others.
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function addAudio(string|SocialAudio $audio): static
    {
        $this->audio[] = is_string($audio) ? new SocialAudio($audio) : $audio;

        return $this;
    }

    /**
     * Replaces every video that was set before.
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function setVideo(string|SocialVideo $video): static
    {
        $this->videos = [];

        return $this->addVideo($video);
    }

    /**
     * Adds one more video after the others.
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function addVideo(string|SocialVideo $video): static
    {
        $this->videos[] = is_string($video) ? new SocialVideo($video) : $video;

        return $this;
    }

    /**
     * Replaces every image that was set before.
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function setImage(string|SocialImage $image): static
    {
        $this->images = [$this->normalizeImage($image)];

        return $this;
    }

    /**
     * Adds one more image after the others.
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function addImage(string|SocialImage $image): static
    {
        $this->images[] = $this->normalizeImage($image);

        return $this;
    }

    /**
     * Replaces every image that was set before.
     *
     * @param list<string|SocialImage> $images
     * @throws SeoInvalidArgumentException When an entry has another type, or a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function setImages(array $images): static
    {
        $this->images = [];

        foreach ($images as $image) {
            $this->images[] = $this->normalizeImage(self::imageOf($image));
        }

        return $this;
    }

    /** @param string $time an ISO 8601 date or date and time */
    public function setArticlePublishedTime(string $time): static
    {
        $this->articlePublishedTime = $time;

        return $this;
    }

    /** @param string $time an ISO 8601 date or date and time */
    public function setArticleModifiedTime(string $time): static
    {
        $this->articleModifiedTime = $time;

        return $this;
    }

    /** @param string $time an ISO 8601 date or date and time */
    public function setArticleExpirationTime(string $time): static
    {
        $this->articleExpirationTime = $time;

        return $this;
    }

    /**
     * Replaces the earlier list. The URLs are not checked.
     *
     * @param list<string> $profileUrls URLs of the authors' `profile` pages, not their names
     * @throws SeoInvalidArgumentException When an entry is not a string.
     */
    public function setArticleAuthors(array $profileUrls): static
    {
        $this->articleAuthors = self::textList($profileUrls, 'article authors');

        return $this;
    }

    public function setArticleSection(string $section): static
    {
        $this->articleSection = $section;

        return $this;
    }

    /**
     * Replaces the earlier list.
     *
     * @param list<string> $tags
     * @throws SeoInvalidArgumentException When an entry is not a string.
     */
    public function setArticleTags(array $tags): static
    {
        $this->articleTags = self::textList($tags, 'article tags');

        return $this;
    }

    public function setProductBrand(string $brand): static
    {
        $this->productBrand = $brand;

        return $this;
    }

    /** @param string $availability `in stock`, `out of stock`, `preorder`, `available for order`, or `discontinued` */
    public function setProductAvailability(string $availability): static
    {
        $this->productAvailability = $availability;

        return $this;
    }

    /** @param string $condition `new`, `refurbished`, `used`, `used_like_new`, `used_good`, `used_fair`, `open_box_new`, or `cpo` */
    public function setProductCondition(string $condition): static
    {
        $this->productCondition = $condition;

        return $this;
    }

    /**
     * Writes the price as `og:price:*` and as `product:price:*`.
     *
     * @param string $amount the price without a discount, with a dot and without a symbol, such as `1500.00`
     * @param string $currency a three-letter ISO 4217 code, such as `USD`
     */
    public function setProductPrice(string $amount, string $currency): static
    {
        $this->productPriceAmount = $amount;
        $this->productPriceCurrency = $currency;

        return $this;
    }

    /**
     * Writes the reduced price as `product:sale_price:*`, and its period as `product:sale_price_dates:*`. For Pinterest, it also writes the price of
     * setProductPrice() as `og:price:standard_amount`, and the period as `og:price:start_date` and `og:price:end_date`.
     * setProductPrice() keeps the price without the discount. The values are not checked.
     *
     * @param string $amount with a dot and without a symbol, such as `1200.00`
     * @param string $currency the same code as in setProductPrice()
     * @param string|null $start a date and time with an offset, such as `2026-11-24T09:30+02:00`
     * @param string|null $end in the same format
     */
    public function setProductSalePrice(string $amount, string $currency, ?string $start = null, ?string $end = null): static
    {
        $this->productSalePriceAmount = $amount;
        $this->productSalePriceCurrency = $currency;
        $this->productSaleStart = $start;
        $this->productSaleEnd = $end;

        return $this;
    }

    /** @param string $id one ID for all variants of a product, such as its colors and sizes */
    public function setProductItemGroupId(string $id): static
    {
        $this->productItemGroupId = $id;

        return $this;
    }

    /**
     * @param string $gtin the barcode number: 8, 12, 13, or 14 digits
     * @throws SeoInvalidArgumentException When it is not such a number, or its last digit does not fit the others.
     */
    public function setProductGtin(string $gtin): static
    {
        if (!ProductCode::isGtin($gtin)) {
            throw SeoInvalidArgumentException::invalidValue('product GTIN', '[' . ReadableText::from($gtin, 100) . '] is not a barcode number of 8, 12, 13, or 14 digits with a correct last digit.');
        }

        $this->productGtin = $gtin;

        return $this;
    }

    /** @param string $partNumber the part number that the manufacturer gave the product */
    public function setProductMfrPartNo(string $partNumber): static
    {
        $this->productMfrPartNo = $partNumber;

        return $this;
    }

    /** @param string $gender `female`, `male`, or `unisex` */
    public function setProductGender(string $gender): static
    {
        $this->productGender = $gender;

        return $this;
    }

    /**
     * @param string $isbn 13 digits that start with 978 or 979, without dashes
     * @throws SeoInvalidArgumentException When it is not such a number, or its last digit does not fit the others.
     */
    public function setProductIsbn(string $isbn): static
    {
        if (!ProductCode::isIsbn13($isbn)) {
            throw SeoInvalidArgumentException::invalidValue('product ISBN', '[' . ReadableText::from($isbn, 100) . '] is not an ISBN of 13 digits without dashes, with a correct last digit.');
        }

        $this->productIsbn = $isbn;

        return $this;
    }

    /**
     * Replaces the earlier labels. Their length is not checked.
     *
     * @param list<string> $labels texts for your ads, such as `Summer sale`, at most five, and meant to have at most 100 characters each; visitors
     *   can read them in the page
     * @throws SeoInvalidArgumentException When there are more than five, or an entry is not a string.
     */
    public function setProductCustomLabels(array $labels): static
    {
        $labels = self::textList($labels, 'product custom labels');
        if (count($labels) > 5) {
            throw SeoInvalidArgumentException::invalidValue('product custom labels', 'Expected at most 5 labels.');
        }
        $this->productCustomLabels = $labels;

        return $this;
    }

    /** @param string $category the name or ID of a category in the product taxonomy of Google, such as `212` */
    public function setProductCategory(string $category): static
    {
        $this->productCategory = $category;

        return $this;
    }

    /** @param string $id your own ID of the product, as in your Facebook catalog */
    public function setProductRetailerItemId(string $id): static
    {
        $this->productRetailerItemId = $id;

        return $this;
    }

    /**
     * Writes the rating of a product for Pinterest, as `og:rating`, `og:rating_scale`, and `og:rating_count`.
     *
     * @param int|float $value the average rating, such as 4.5
     * @param int $count the number of ratings
     * @param int $scale the highest rating that a person can give
     * @throws SeoInvalidArgumentException When the count or scale is below 1, or the value is not between 0 and the scale.
     */
    public function setProductRating(int|float $value, int $count, int $scale = 5): static
    {
        if ($count < 1) {
            throw SeoInvalidArgumentException::invalidValue('product rating count', "Expected a number from 1 up, [{$count}] given.");
        }
        if ($scale < 1) {
            throw SeoInvalidArgumentException::invalidValue('product rating scale', "Expected a number from 1 up, [{$scale}] given.");
        }
        if (!($value >= 0 && $value <= $scale)) {
            throw SeoInvalidArgumentException::invalidValue('product rating', "Expected a number from 0 to {$scale}.");
        }

        $this->productRating = [
            'value' => is_float($value) ? rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.') : (string) $value,
            'scale' => (string) $scale,
            'count' => (string) $count,
        ];

        return $this;
    }

    /**
     * Adds a color of a product for Pinterest, as `product:color`, `product:color:map`, and `product:color:image`.
     *
     * @param string $name the name in your shop, such as `Hazel`
     * @param string $map the closest color of PRODUCT_COLORS, such as `brown`
     * @param string|null $imageUrl an image of the product in this color, or null for none
     * @throws SeoInvalidArgumentException When the name is blank, the map is not a color of Pinterest, or the URL is not a full HTTP or HTTPS URL.
     */
    public function addProductColor(string $name, string $map, ?string $imageUrl = null): static
    {
        if (BlankText::isBlank($name)) {
            throw SeoInvalidArgumentException::emptyField('product color');
        }
        if (!in_array($map, self::PRODUCT_COLORS, true)) {
            throw SeoInvalidArgumentException::invalidValue('product color map', '[' . ReadableText::from($map, 100) . '] is not one of ' . implode(', ', self::PRODUCT_COLORS) . '.');
        }

        $imageUrl = $imageUrl === null ? null : BlankText::trimUrl($imageUrl);
        if ($imageUrl !== null && !HttpUrlValidator::isValid($imageUrl)) {
            throw SeoInvalidArgumentException::invalidValue('product color image', '[' . ReadableText::from($imageUrl, 200) . '] is not an absolute HTTP or HTTPS URL.');
        }

        $this->productColors[] = ['name' => $name, 'map' => $map, 'image' => $imageUrl];

        return $this;
    }

    /**
     * @param string $time the ISO 8601 date when the product is no longer sold, such as `2027-01-31`, for Pinterest
     * @throws SeoInvalidArgumentException When it is not such a date.
     */
    public function setProductExpirationTime(string $time): static
    {
        if (!SchemaLiteral::isDate($time)) {
            throw SeoInvalidArgumentException::invalidValue('product expiration time', '[' . ReadableText::from($time, 100) . '] is not an ISO 8601 date such as 2027-01-31 or 2027-01-31T09:00:00+02:00.');
        }

        $this->productExpirationTime = $time;

        return $this;
    }

    /**
     * Writes where the product can be shipped to, for Pinterest: one `og:availability:destinations` for each country.
     *
     * @param list<string> $countries two-letter ISO 3166-1 codes in capital letters, such as `EG`, or only `All`
     * @throws SeoInvalidArgumentException When a value is not such a code.
     */
    public function setProductShippingCountries(array $countries): static
    {
        $countries = self::textList($countries, 'product shipping countries');
        foreach ($countries as $country) {
            if (preg_match('/\A[A-Z]{2}\z/', $country) !== 1 && $countries !== ['All']) {
                throw SeoInvalidArgumentException::invalidValue('product shipping countries', '[' . ReadableText::from($country, 100) . '] is not a two-letter country code in capital letters. For every country, pass only All.');
            }
        }

        $this->productShippingCountries = $countries;

        return $this;
    }

    /**
     * Writes the pages of related products on the same domain, for Pinterest, as `og:see_also`.
     *
     * @param list<string> $urls at most six full HTTP or HTTPS URLs
     * @throws SeoInvalidArgumentException When there are more, or a URL is not valid.
     */
    public function setProductRelatedUrls(array $urls): static
    {
        $this->productRelatedUrls = self::pinterestUrls($urls, 'product related URLs');

        return $this;
    }

    /**
     * Writes pages that tell more about the product, for Pinterest, as `og:referenced`. They can be on another domain.
     *
     * @param list<string> $urls at most six full HTTP or HTTPS URLs
     * @throws SeoInvalidArgumentException When there are more, or a URL is not valid.
     */
    public function setProductReferencedUrls(array $urls): static
    {
        $this->productReferencedUrls = self::pinterestUrls($urls, 'product referenced URLs');

        return $this;
    }

    /**
     * Writes the reduced price of setProductSalePrice() in `og:price:amount` and `product:price:amount`, where Pinterest reads the price of today.
     * Facebook does not say which price it expects there during a sale, so do not use it on a page that a Facebook catalog reads.
     * Use it only while the sale runs.
     */
    public function useSalePriceForPinterest(bool $use = true): static
    {
        $this->isSalePriceForPinterest = $use;

        return $this;
    }

    /** @param string $appId the ID of your Facebook app, for Facebook Insights; sharing works without it */
    public function setFacebookAppId(string $appId): static
    {
        $this->facebookAppId = $appId;

        return $this;
    }

    /**
     * Returns the tags of the values that you set. A blank value gives no tag, and an image, video, or audio file with a blank URL gives none at
     * all.
     * Some product values are written twice, because Pinterest has its own names, such as `og:brand` beside `product:brand`.
     */
    public function toCollection(): SocialMetaCollection
    {
        $tags = [];

        $this->addScalarTags($tags);
        $this->addImageTags($tags);
        $this->addArticleTags($tags);
        $this->addProductTags($tags);
        $this->addTagWhenPresent($tags, 'fb:app_id', $this->facebookAppId);

        return new SocialMetaCollection($tags);
    }

    public function toRenderOutput(): SocialMetaRenderOutput
    {
        return new SocialMetaRenderOutput($this->toCollection());
    }

    /**
     * @return list<array{name: string, content: string, attribute: string}>
     */
    public function toArray(): array
    {
        return $this->toCollection()->toArray();
    }

    /** Returns the tags with escaped values, so print them as they are. */
    public function toHtml(string $separator = "\n"): string
    {
        return $this->toCollection()->toHtml($separator);
    }

    private function normalizeImage(string|SocialImage $image): SocialImage
    {
        if ($image instanceof SocialImage) {
            return $image;
        }

        return new SocialImage($image);
    }

    /** @param list<SocialMetaTag> $tags */
    private function addScalarTags(array &$tags): void
    {
        $this->addTagWhenPresent($tags, 'og:title', $this->title);
        $this->addTagWhenPresent($tags, 'og:description', $this->description);
        $this->addTagWhenPresent($tags, 'og:type', $this->type);
        $this->addTagWhenPresent($tags, 'og:url', $this->url);
        $this->addTagWhenPresent($tags, 'og:site_name', $this->siteName);
        $this->addTagWhenPresent($tags, 'og:locale', $this->locale);
        foreach ($this->alternateLocales as $locale) {
            $this->addTagWhenPresent($tags, 'og:locale:alternate', $locale);
        }
        $this->addTagWhenPresent($tags, 'og:determiner', $this->determiner);

        foreach (array_filter($this->audio, static fn(SocialAudio $audio): bool => !BlankText::isBlank($audio->url)) as $audio) {
            $this->addTagWhenPresent($tags, 'og:audio', $audio->url);
            $this->addTagWhenPresent($tags, 'og:audio:secure_url', $audio->secureUrl);
            $this->addTagWhenPresent($tags, 'og:audio:type', $audio->type);
        }

        foreach (array_filter($this->videos, static fn(SocialVideo $video): bool => !BlankText::isBlank($video->url)) as $video) {
            $this->addTagWhenPresent($tags, 'og:video', $video->url);
            $this->addTagWhenPresent($tags, 'og:video:secure_url', $video->secureUrl);
            $this->addTagWhenPresent($tags, 'og:video:type', $video->type);
            $this->addTagWhenPresent($tags, 'og:video:width', $video->width === null ? null : (string) $video->width);
            $this->addTagWhenPresent($tags, 'og:video:height', $video->height === null ? null : (string) $video->height);
            $this->addTagWhenPresent($tags, 'og:video:alt', $video->alt);
        }
    }

    private static function imageOf(mixed $image): string|SocialImage
    {
        if (!is_string($image) && !$image instanceof SocialImage) {
            throw SeoInvalidArgumentException::invalidValue('images', 'Expected a list of URLs and SocialImage objects, ' . get_debug_type($image) . ' given.');
        }

        return $image;
    }

    /**
     * @param array<array-key, mixed> $urls
     * @return list<string>
     */
    private static function pinterestUrls(array $urls, string $field): array
    {
        if (count($urls) > 6) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected at most 6 URLs.');
        }

        return array_map(static function (string $url) use ($field): string {
            $url = BlankText::trimUrl($url);
            if (!HttpUrlValidator::isValid($url)) {
                throw SeoInvalidArgumentException::invalidValue($field, '[' . ReadableText::from($url, 200) . '] is not an absolute HTTP or HTTPS URL.');
            }

            return $url;
        }, self::textList($urls, $field));
    }

    /**
     * PHP checks only that a list is an array, so its values are checked here.
     *
     * @param array<array-key, mixed> $values
     * @return list<string>
     */
    private static function textList(array $values, string $field): array
    {
        $texts = [];
        foreach ($values as $value) {
            if (!is_string($value)) {
                throw SeoInvalidArgumentException::invalidValue($field, 'Expected a list of strings, ' . get_debug_type($value) . ' given.');
            }
            $texts[] = $value;
        }

        return $texts;
    }

    /** @param list<SocialMetaTag> $tags */
    private function addArticleTags(array &$tags): void
    {
        $this->addTagWhenPresent($tags, 'article:published_time', $this->articlePublishedTime);
        $this->addTagWhenPresent($tags, 'article:modified_time', $this->articleModifiedTime);
        $this->addTagWhenPresent($tags, 'article:expiration_time', $this->articleExpirationTime);
        foreach ($this->articleAuthors as $author) {
            $this->addTagWhenPresent($tags, 'article:author', $author);
        }
        $this->addTagWhenPresent($tags, 'article:section', $this->articleSection);
        foreach ($this->articleTags as $tag) {
            $this->addTagWhenPresent($tags, 'article:tag', $tag);
        }
    }

    /**
     * Adds the product tags, and a second time those that Pinterest reads under other names.
     * With useSalePriceForPinterest() and a sale price, the reduced price takes the place of the normal one.
     *
     * @param list<SocialMetaTag> $tags
     */
    private function addProductTags(array &$tags): void
    {
        $this->addTagWhenPresent($tags, 'product:brand', $this->productBrand);
        $this->addTagWhenPresent($tags, 'product:availability', $this->productAvailability);
        $this->addTagWhenPresent($tags, 'product:condition', $this->productCondition);
        $isReducedPrice = $this->isSalePriceForPinterest && $this->productSalePriceAmount !== null;
        $priceAmount = $isReducedPrice ? $this->productSalePriceAmount : $this->productPriceAmount;
        $priceCurrency = $isReducedPrice ? $this->productSalePriceCurrency : $this->productPriceCurrency;
        // The Facebook catalog reference requires the price under both names.
        $this->addTagWhenPresent($tags, 'og:price:amount', $priceAmount);
        $this->addTagWhenPresent($tags, 'og:price:currency', $priceCurrency);
        $this->addTagWhenPresent($tags, 'product:price:amount', $priceAmount);
        $this->addTagWhenPresent($tags, 'product:price:currency', $priceCurrency);
        $this->addTagWhenPresent($tags, 'product:sale_price:amount', $this->productSalePriceAmount);
        $this->addTagWhenPresent($tags, 'product:sale_price:currency', $this->productSalePriceCurrency);
        $this->addTagWhenPresent($tags, 'product:sale_price_dates:start', $this->productSaleStart);
        $this->addTagWhenPresent($tags, 'product:sale_price_dates:end', $this->productSaleEnd);
        $this->addTagWhenPresent($tags, 'product:retailer_item_id', $this->productRetailerItemId);
        $this->addTagWhenPresent($tags, 'product:item_group_id', $this->productItemGroupId);
        $this->addTagWhenPresent($tags, 'product:gtin', $this->productGtin);
        $this->addTagWhenPresent($tags, 'product:category', $this->productCategory);
        $this->addTagWhenPresent($tags, 'product:mfr_part_no', $this->productMfrPartNo);
        $this->addTagWhenPresent($tags, 'product:gender', $this->productGender);
        $this->addTagWhenPresent($tags, 'product:isbn', $this->productIsbn);
        foreach ($this->productCustomLabels as $index => $label) {
            $this->addTagWhenPresent($tags, 'product:custom_label_' . $index, $label);
        }

        // Pinterest has its own names for these. It reads the price from `product:price:*`.
        $this->addTagWhenPresent($tags, 'og:brand', $this->productBrand);
        $this->addTagWhenPresent($tags, 'og:availability', match ($this->productAvailability) {
            'in stock' => 'instock',
            'available for order' => 'backorder',
            default => $this->productAvailability,
        });
        if ($this->productSalePriceAmount !== null) {
            $this->addTagWhenPresent($tags, 'og:price:standard_amount', $this->productPriceAmount);
            $this->addTagWhenPresent($tags, 'og:price:start_date', $this->productSaleStart);
            $this->addTagWhenPresent($tags, 'og:price:end_date', $this->productSaleEnd);
        }

        // Pinterest asks for one of the three codes.
        $codeTag = match (true) {
            $this->productIsbn !== null => 'og:isbn',
            preg_match('/\A\d{12}\z/', (string) $this->productGtin) === 1 => 'og:upc',
            preg_match('/\A(?:\d{8}|\d{13})\z/', (string) $this->productGtin) === 1 => 'og:ean',
            default => null,
        };
        if ($codeTag !== null) {
            $this->addTagWhenPresent($tags, $codeTag, $this->productIsbn ?? $this->productGtin);
        }

        $rating = $this->productRating;
        if ($rating !== null) {
            $this->addTagWhenPresent($tags, 'og:rating', $rating['value']);
            $this->addTagWhenPresent($tags, 'og:rating_scale', $rating['scale']);
            $this->addTagWhenPresent($tags, 'og:rating_count', $rating['count']);
        }
        foreach ($this->productColors as $color) {
            $this->addTagWhenPresent($tags, 'product:color', $color['name']);
            $this->addTagWhenPresent($tags, 'product:color:map', $color['map']);
            $this->addTagWhenPresent($tags, 'product:color:image', $color['image']);
        }
        $this->addTagWhenPresent($tags, 'product:expiration_time', $this->productExpirationTime);
        foreach ($this->productShippingCountries as $country) {
            $this->addTagWhenPresent($tags, 'og:availability:destinations', $country);
        }
        foreach ($this->productRelatedUrls as $url) {
            $this->addTagWhenPresent($tags, 'og:see_also', $url);
        }
        foreach ($this->productReferencedUrls as $url) {
            $this->addTagWhenPresent($tags, 'og:referenced', $url);
        }
    }

    /** @param list<SocialMetaTag> $tags */
    private function addTagWhenPresent(array &$tags, string $name, ?string $content): void
    {
        if ($content !== null && !BlankText::isBlank($content)) {
            $tags[] = new SocialMetaTag($name, $content, 'property');
        }
    }

    /** @param list<SocialMetaTag> $tags */
    private function addImageTags(array &$tags): void
    {
        foreach ($this->images as $image) {
            // The other values describe the image, so they mean nothing without it.
            if (BlankText::isBlank($image->getUrl())) {
                continue;
            }

            $tags[] = new SocialMetaTag('og:image', $image->getUrl(), 'property');
            $this->addTagWhenPresent($tags, 'og:image:secure_url', $image->getSecureUrl());
            $this->addTagWhenPresent($tags, 'og:image:type', $image->getType());

            if ($image->getWidth() !== null) {
                $tags[] = new SocialMetaTag('og:image:width', (string) $image->getWidth(), 'property');
            }

            if ($image->getHeight() !== null) {
                $tags[] = new SocialMetaTag('og:image:height', (string) $image->getHeight(), 'property');
            }

            $this->addTagWhenPresent($tags, 'og:image:alt', $image->getAlt());
        }
    }
}
