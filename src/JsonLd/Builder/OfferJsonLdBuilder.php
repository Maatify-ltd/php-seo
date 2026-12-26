<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;
use Maatify\Seo\JsonLd\Enum\ItemAvailability;
use Maatify\Seo\JsonLd\Enum\OfferItemCondition;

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

    public function setPrice(int|float|string $price): static
    {
        return $this->set('price', $price);
    }

    public function setPriceCurrency(string $priceCurrency): static
    {
        return $this->set('priceCurrency', $priceCurrency);
    }

    /** @param string|ItemAvailability $availability an enum case, or its Schema.org name or URL */
    public function setAvailability(string|ItemAvailability $availability): static
    {
        return $this->set('availability', $this->schemaOrgEnumValue($availability, ItemAvailability::class, 'availability'));
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    public function setValidFrom(string $validFrom): static
    {
        return $this->set('validFrom', $validFrom);
    }

    public function setPriceValidUntil(string $priceValidUntil): static
    {
        return $this->set('priceValidUntil', $priceValidUntil);
    }

    /** @param string|OfferItemCondition $itemCondition an enum case, or its Schema.org name or URL */
    public function setItemCondition(string|OfferItemCondition $itemCondition): static
    {
        return $this->set('itemCondition', $this->schemaOrgEnumValue($itemCondition, OfferItemCondition::class, 'itemCondition'));
    }

    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $seller */
    public function setSeller(string|array|JsonLdBuilderInterface $seller): static
    {
        return $this->set('seller', $seller instanceof JsonLdBuilderInterface ? $seller : $this->normalizeTypedValues($seller, 'Organization'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $shippingDetails */
    public function setShippingDetails(array|JsonLdBuilderInterface $shippingDetails): static
    {
        return $this->set('shippingDetails', $this->normalizeTypedValues($shippingDetails, 'OfferShippingDetails'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasMerchantReturnPolicy */
    public function setHasMerchantReturnPolicy(array|JsonLdBuilderInterface $hasMerchantReturnPolicy): static
    {
        return $this->set('hasMerchantReturnPolicy', $this->normalizeTypedValues($hasMerchantReturnPolicy, 'MerchantReturnPolicy'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $priceSpecification */
    public function setPriceSpecification(array|JsonLdBuilderInterface $priceSpecification): static
    {
        return $this->set('priceSpecification', $this->normalizeTypedValues($priceSpecification, 'UnitPriceSpecification'));
    }

    public function setValidThrough(string $validThrough): static
    {
        return $this->set('validThrough', $validThrough);
    }
}
