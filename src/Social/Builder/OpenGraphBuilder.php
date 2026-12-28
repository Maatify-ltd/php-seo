<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\Builder;

use Maatify\Seo\Common\Service\HttpUrlValidator;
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

    public function setAudio(string|SocialAudio $audio): static
    {
        $this->audio = [];

        return $this->addAudio($audio);
    }

    public function addAudio(string|SocialAudio $audio): static
    {
        $this->audio[] = is_string($audio) ? new SocialAudio($audio) : $audio;

        return $this;
    }

    public function setVideo(string|SocialVideo $video): static
    {
        $this->videos = [];

        return $this->addVideo($video);
    }

    public function addVideo(string|SocialVideo $video): static
    {
        $this->videos[] = is_string($video) ? new SocialVideo($video) : $video;

        return $this;
    }

    public function setImage(string|SocialImage $image): static
    {
        $this->images = [$this->normalizeImage($image)];

        return $this;
    }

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

    /** @param string $gtin the barcode number, digits only */
    public function setProductGtin(string $gtin): static
    {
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

    /** @param string $isbn 13 digits, without dashes */
    public function setProductIsbn(string $isbn): static
    {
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
        // The Facebook catalog reference requires the price under both names.
        $this->addTagWhenPresent($collection, 'og:price:amount', $this->productPriceAmount);
        $this->addTagWhenPresent($collection, 'og:price:currency', $this->productPriceCurrency);
        $this->addTagWhenPresent($collection, 'product:price:amount', $this->productPriceAmount);
        $this->addTagWhenPresent($collection, 'product:price:currency', $this->productPriceCurrency);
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
