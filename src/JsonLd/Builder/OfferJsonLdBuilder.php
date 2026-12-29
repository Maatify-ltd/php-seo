<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Common\Service\SchemaLiteral;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;

/** Builds an Offer: the price, availability, and seller of one item. */
final class OfferJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasSchemaOrgEnumValues;
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Offer',
        ]);
    }

    /**
     * Stores the price as text. A float keeps at most six decimals, so pass a text such as `19.99` for an exact price. A text is not checked.
     *
     * @throws SeoInvalidArgumentException When the price is INF or NAN.
     */
    public function setPrice(int|float|string $price): static
    {
        return $this->set('price', SchemaLiteral::priceText($price, 'price'));
    }

    public function setPriceCurrency(string $priceCurrency): static
    {
        return $this->set('priceCurrency', $priceCurrency);
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|ItemAvailabilityEnum $availability an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setAvailability(string|ItemAvailabilityEnum $availability): static
    {
        return $this->set('availability', self::schemaOrgEnumValue($availability, ItemAvailabilityEnum::class, 'availability'));
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setValidFrom(string $validFrom): static
    {
        return $this->set('validFrom', $validFrom);
    }

    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setPriceValidUntil(string $priceValidUntil): static
    {
        return $this->set('priceValidUntil', $priceValidUntil);
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|OfferItemConditionEnum $itemCondition an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setItemCondition(string|OfferItemConditionEnum $itemCondition): static
    {
        return $this->set('itemCondition', self::schemaOrgEnumValue($itemCondition, OfferItemConditionEnum::class, 'itemCondition'));
    }

    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $seller
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSeller(string|array|JsonLdBuilderInterface $seller): static
    {
        return $this->set('seller', $seller instanceof JsonLdBuilderInterface ? $seller : $this->normalizeTypedValues($seller, 'Organization'));
    }

    /**
     * `OfferShippingDetails` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $shippingDetails
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setShippingDetails(array|JsonLdBuilderInterface $shippingDetails): static
    {
        return $this->set('shippingDetails', $this->normalizeTypedValues($shippingDetails, 'OfferShippingDetails'));
    }

    /**
     * `MerchantReturnPolicy` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasMerchantReturnPolicy
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setHasMerchantReturnPolicy(array|JsonLdBuilderInterface $hasMerchantReturnPolicy): static
    {
        return $this->set('hasMerchantReturnPolicy', $this->normalizeTypedValues($hasMerchantReturnPolicy, 'MerchantReturnPolicy'));
    }

    /**
     * `UnitPriceSpecification` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $priceSpecification
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPriceSpecification(array|JsonLdBuilderInterface $priceSpecification): static
    {
        return $this->set('priceSpecification', $this->normalizeTypedValues($priceSpecification, 'UnitPriceSpecification'));
    }

    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setValidThrough(string $validThrough): static
    {
        return $this->set('validThrough', $validThrough);
    }
}
