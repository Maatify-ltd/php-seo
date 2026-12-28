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

    /** @throws SeoInvalidArgumentException When the value is not a valid absolute HTTP or HTTPS URL. */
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

    /** @param list<string> $locales other locales the page is available in, such as `fr_FR` */
    public function setAlternateLocales(array $locales): static
    {
        $this->alternateLocales = self::textList($locales, 'alternate locales');

        return $this;
    }

    public function setDeterminer(string $determiner): static
    {
        $this->determiner = $determiner;

        return $this;
    }

    /** Replaces every audio file that was set before. */
    public function setAudio(string|SocialAudio $audio): static
    {
        $this->audio = [];

        return $this->addAudio($audio);
    }

    /** Adds one more audio file after the others. */
    public function addAudio(string|SocialAudio $audio): static
    {
        $this->audio[] = is_string($audio) ? new SocialAudio($audio) : $audio;

        return $this;
    }

    /** Replaces every video that was set before. */
    public function setVideo(string|SocialVideo $video): static
    {
        $this->videos = [];

        return $this->addVideo($video);
    }

    /** Adds one more video after the others. */
    public function addVideo(string|SocialVideo $video): static
    {
        $this->videos[] = is_string($video) ? new SocialVideo($video) : $video;

        return $this;
    }

    /** Replaces every image that was set before. */
    public function setImage(string|SocialImage $image): static
    {
        $this->images = [$this->normalizeImage($image)];

        return $this;
    }

    /** Adds one more image after the others. */
    public function addImage(string|SocialImage $image): static
    {
        $this->images[] = $this->normalizeImage($image);

        return $this;
    }

    /**
     * @param list<string|SocialImage> $images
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

    /** @param list<string> $profileUrls URLs of the authors' `profile` pages, not their names */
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

    /** @param list<string> $tags */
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
     * Writes the reduced price as `product:sale_price:*`, and its period as `product:sale_price_dates:*`.
     * setProductPrice() keeps the price without the discount.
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
     * @param string $isbn 13 digits, without dashes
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

    /** @param list<string> $labels texts for your ads, such as `Summer sale`, at most five of 100 characters each; visitors can read them in the page */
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
     * Facebook wants the price without the discount there, so do not use it on a page that a Facebook catalog reads.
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

    public function toCollection(): SocialMetaCollection
    {
        $collection = new SocialMetaCollection();

        $this->addScalarTags($collection);
        $this->addImageTags($collection);
        $this->addArticleTags($collection);
        $this->addProductTags($collection);
        $this->addTagWhenPresent($collection, 'fb:app_id', $this->facebookAppId);

        return $collection;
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

    private function addScalarTags(SocialMetaCollection $collection): void
    {
        $this->addTagWhenPresent($collection, 'og:title', $this->title);
        $this->addTagWhenPresent($collection, 'og:description', $this->description);
        $this->addTagWhenPresent($collection, 'og:type', $this->type);
        $this->addTagWhenPresent($collection, 'og:url', $this->url);
        $this->addTagWhenPresent($collection, 'og:site_name', $this->siteName);
        $this->addTagWhenPresent($collection, 'og:locale', $this->locale);
        foreach ($this->alternateLocales as $locale) {
            $this->addTagWhenPresent($collection, 'og:locale:alternate', $locale);
        }
        $this->addTagWhenPresent($collection, 'og:determiner', $this->determiner);

        foreach ($this->audio as $audio) {
            $this->addTagWhenPresent($collection, 'og:audio', $audio->url);
            $this->addTagWhenPresent($collection, 'og:audio:secure_url', $audio->secureUrl);
            $this->addTagWhenPresent($collection, 'og:audio:type', $audio->type);
        }

        foreach ($this->videos as $video) {
            $this->addTagWhenPresent($collection, 'og:video', $video->url);
            $this->addTagWhenPresent($collection, 'og:video:secure_url', $video->secureUrl);
            $this->addTagWhenPresent($collection, 'og:video:type', $video->type);
            $this->addTagWhenPresent($collection, 'og:video:width', $video->width === null ? null : (string) $video->width);
            $this->addTagWhenPresent($collection, 'og:video:height', $video->height === null ? null : (string) $video->height);
            $this->addTagWhenPresent($collection, 'og:video:alt', $video->alt);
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

    private function addArticleTags(SocialMetaCollection $collection): void
    {
        $this->addTagWhenPresent($collection, 'article:published_time', $this->articlePublishedTime);
        $this->addTagWhenPresent($collection, 'article:modified_time', $this->articleModifiedTime);
        $this->addTagWhenPresent($collection, 'article:expiration_time', $this->articleExpirationTime);
        foreach ($this->articleAuthors as $author) {
            $this->addTagWhenPresent($collection, 'article:author', $author);
        }
        $this->addTagWhenPresent($collection, 'article:section', $this->articleSection);
        foreach ($this->articleTags as $tag) {
            $this->addTagWhenPresent($collection, 'article:tag', $tag);
        }
    }

    private function addProductTags(SocialMetaCollection $collection): void
    {
        $this->addTagWhenPresent($collection, 'product:brand', $this->productBrand);
        $this->addTagWhenPresent($collection, 'product:availability', $this->productAvailability);
        $this->addTagWhenPresent($collection, 'product:condition', $this->productCondition);
        $isReducedPrice = $this->isSalePriceForPinterest && $this->productSalePriceAmount !== null;
        $priceAmount = $isReducedPrice ? $this->productSalePriceAmount : $this->productPriceAmount;
        $priceCurrency = $isReducedPrice ? $this->productSalePriceCurrency : $this->productPriceCurrency;
        // The Facebook catalog reference requires the price under both names.
        $this->addTagWhenPresent($collection, 'og:price:amount', $priceAmount);
        $this->addTagWhenPresent($collection, 'og:price:currency', $priceCurrency);
        $this->addTagWhenPresent($collection, 'product:price:amount', $priceAmount);
        $this->addTagWhenPresent($collection, 'product:price:currency', $priceCurrency);
        $this->addTagWhenPresent($collection, 'product:sale_price:amount', $this->productSalePriceAmount);
        $this->addTagWhenPresent($collection, 'product:sale_price:currency', $this->productSalePriceCurrency);
        $this->addTagWhenPresent($collection, 'product:sale_price_dates:start', $this->productSaleStart);
        $this->addTagWhenPresent($collection, 'product:sale_price_dates:end', $this->productSaleEnd);
        $this->addTagWhenPresent($collection, 'product:retailer_item_id', $this->productRetailerItemId);
        $this->addTagWhenPresent($collection, 'product:item_group_id', $this->productItemGroupId);
        $this->addTagWhenPresent($collection, 'product:gtin', $this->productGtin);
        $this->addTagWhenPresent($collection, 'product:category', $this->productCategory);
        $this->addTagWhenPresent($collection, 'product:mfr_part_no', $this->productMfrPartNo);
        $this->addTagWhenPresent($collection, 'product:gender', $this->productGender);
        $this->addTagWhenPresent($collection, 'product:isbn', $this->productIsbn);
        foreach ($this->productCustomLabels as $index => $label) {
            $this->addTagWhenPresent($collection, 'product:custom_label_' . $index, $label);
        }

        // Pinterest has its own names for these. It reads the price from `product:price:*`.
        $this->addTagWhenPresent($collection, 'og:brand', $this->productBrand);
        $this->addTagWhenPresent($collection, 'og:availability', match ($this->productAvailability) {
            'in stock' => 'instock',
            'available for order' => 'backorder',
            default => $this->productAvailability,
        });
        if ($this->productSalePriceAmount !== null) {
            $this->addTagWhenPresent($collection, 'og:price:standard_amount', $this->productPriceAmount);
            $this->addTagWhenPresent($collection, 'og:price:start_date', $this->productSaleStart);
            $this->addTagWhenPresent($collection, 'og:price:end_date', $this->productSaleEnd);
        }

        // Pinterest asks for one of the three codes.
        $codeTag = match (true) {
            $this->productIsbn !== null => 'og:isbn',
            preg_match('/\A\d{12}\z/', (string) $this->productGtin) === 1 => 'og:upc',
            preg_match('/\A(?:\d{8}|\d{13})\z/', (string) $this->productGtin) === 1 => 'og:ean',
            default => null,
        };
        if ($codeTag !== null) {
            $this->addTagWhenPresent($collection, $codeTag, $this->productIsbn ?? $this->productGtin);
        }

        $rating = $this->productRating;
        if ($rating !== null) {
            $this->addTagWhenPresent($collection, 'og:rating', $rating['value']);
            $this->addTagWhenPresent($collection, 'og:rating_scale', $rating['scale']);
            $this->addTagWhenPresent($collection, 'og:rating_count', $rating['count']);
        }
        foreach ($this->productColors as $color) {
            $this->addTagWhenPresent($collection, 'product:color', $color['name']);
            $this->addTagWhenPresent($collection, 'product:color:map', $color['map']);
            $this->addTagWhenPresent($collection, 'product:color:image', $color['image']);
        }
        $this->addTagWhenPresent($collection, 'product:expiration_time', $this->productExpirationTime);
        foreach ($this->productShippingCountries as $country) {
            $this->addTagWhenPresent($collection, 'og:availability:destinations', $country);
        }
        foreach ($this->productRelatedUrls as $url) {
            $this->addTagWhenPresent($collection, 'og:see_also', $url);
        }
        foreach ($this->productReferencedUrls as $url) {
            $this->addTagWhenPresent($collection, 'og:referenced', $url);
        }
    }

    private function addTagWhenPresent(SocialMetaCollection $collection, string $name, ?string $content): void
    {
        if ($content !== null) {
            $collection->add(new SocialMetaTag($name, $content, 'property'));
        }
    }

    private function addImageTags(SocialMetaCollection $collection): void
    {
        foreach ($this->images as $image) {
            $collection->add(new SocialMetaTag('og:image', $image->getUrl(), 'property'));
            $this->addTagWhenPresent($collection, 'og:image:secure_url', $image->getSecureUrl());
            $this->addTagWhenPresent($collection, 'og:image:type', $image->getType());

            if ($image->getWidth() !== null) {
                $collection->add(new SocialMetaTag('og:image:width', (string) $image->getWidth(), 'property'));
            }

            if ($image->getHeight() !== null) {
                $collection->add(new SocialMetaTag('og:image:height', (string) $image->getHeight(), 'property'));
            }

            $this->addTagWhenPresent($collection, 'og:image:alt', $image->getAlt());
        }
    }
}
