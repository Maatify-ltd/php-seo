<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Factory;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;

/** Page presets for stores: products, categories, search results, brands, and offers. SeoPagePresetFactory lists the options. */
final class EcommerceSeoPresetFactory
{
    /**
     * Does the same as SeoPagePresetFactory::product(), which lists the keys of $product.
     *
     * @param array<string, mixed> $product
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function productDetail(string $title, ?string $description, array $product, array $options = []): SeoPagePresetOutputDTO
    {
        DomainSeoPresetFactoryHelper::requireString($product, 'name', 'product.name');

        return SeoPagePresetFactory::product($title, $description, $product, $options);
    }

    /**
     * Does the same as SeoPagePresetFactory::category(), which describes the items.
     *
     * @param list<array<string, mixed>|string> $items
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is wrong
     */
    public static function categoryListing(string $title, ?string $description = null, array $items = [], array $options = []): SeoPagePresetOutputDTO
    {
        return SeoPagePresetFactory::category($title, $description, $items, $options);
    }

    /**
     * Builds a page of search results. It is `noindex, follow`, unless $options has `robots`, because search engines should not index such pages.
     *
     * @param list<array<string, mixed>|string> $items the same items as in SeoPagePresetFactory::category()
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is wrong
     */
    public static function searchResults(string $title, ?string $description = null, array $items = [], array $options = []): SeoPagePresetOutputDTO
    {
        if (!array_key_exists('robots', $options)) {
            $options['robots'] = ['noindex', 'follow'];
        }

        return SeoPagePresetFactory::category($title, $description, $items, $options);
    }

    /**
     * Does the same as SeoPagePresetFactory::category(), which describes the items.
     *
     * @param list<array<string, mixed>|string> $items
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is wrong
     */
    public static function brandPage(string $title, ?string $description = null, array $items = [], array $options = []): SeoPagePresetOutputDTO
    {
        return SeoPagePresetFactory::category($title, $description, $items, $options);
    }

    /**
     * Builds a page about one offer, with a WebPage and an Offer schema.
     *
     * $offer can have `price`, `currency`, `availability`, `condition`, and `seller` (a name, or an array of Schema.org properties). Any other key
     * is ignored.
     *
     * @param array<string, mixed> $offer
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is wrong, or $offer holds an option such as `canonicalUrl` and $options is empty
     */
    public static function offerLanding(string $title, ?string $description, array $offer = [], array $options = []): SeoPagePresetOutputDTO
    {
        DomainSeoPresetFactoryHelper::refuseOptionsAsData($offer, $options, 'offer');
        $offer = DomainSeoPresetFactoryHelper::withoutNullRecords($offer, 'seller');
        $canonical = DomainSeoPresetFactoryHelper::canonicalFromOptions($options);
        $builder = new OfferJsonLdBuilder();

        if ($canonical !== null) {
            $builder->setUrl($canonical);
        }

        if (array_key_exists('price', $offer)) {
            $builder->setPrice(DomainSeoPresetFactoryHelper::expectPrice($offer['price'], 'offer.price'));
        }

        if (array_key_exists('currency', $offer)) {
            $builder->setPriceCurrency(DomainSeoPresetFactoryHelper::expectCurrency($offer['currency'], 'offer.currency'));
        }

        if (array_key_exists('availability', $offer)) {
            $builder->setAvailability(DomainSeoPresetFactoryHelper::expectSchemaOrgEnum($offer['availability'], ItemAvailabilityEnum::class, 'offer.availability'));
        }

        if (array_key_exists('condition', $offer)) {
            $builder->setItemCondition(DomainSeoPresetFactoryHelper::expectSchemaOrgEnum($offer['condition'], OfferItemConditionEnum::class, 'offer.condition'));
        }

        if (array_key_exists('seller', $offer)) {
            $seller = is_array($offer['seller'])
                ? DomainSeoPresetFactoryHelper::associativeArray($offer['seller'], 'offer.seller', 'a string or an associative array')
                : DomainSeoPresetFactoryHelper::expectString($offer['seller'], 'offer.seller', 'a string or an associative array');

            $builder->setSeller($seller);
        }

        $options = DomainSeoPresetFactoryHelper::appendExtraSchema($options, new JsonLdSchemaDTO($builder->toArray()));

        return SeoPagePresetFactory::generic($title, $description, $options);
    }
}
