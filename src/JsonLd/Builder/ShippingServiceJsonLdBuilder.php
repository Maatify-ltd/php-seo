<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasNestedTypeNormalization;
use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\Enum\FulfillmentTypeEnum;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Builds a ShippingService: one shipping option of a store, with its costs and delivery times. */
final class ShippingServiceJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasNestedTypeNormalization {
        defaultTypedValue as private addDefaultType;
    }
    use HasSchemaOrgEnumValues;

    /** For each type, the default type of each property that holds nodes. */
    private const PARTS = [
        'DefinedRegion' => ['postalCodeRange' => 'PostalCodeRangeSpecification'],
        'MemberProgramTier' => ['isTierOf' => 'MemberProgram'],
        'ServicePeriod' => ['businessDays' => 'OpeningHoursSpecification', 'duration' => 'QuantitativeValue'],
        'ShippingConditions' => [
            'depth' => 'QuantitativeValue',
            'height' => 'QuantitativeValue',
            'numItems' => 'QuantitativeValue',
            'orderValue' => 'MonetaryAmount',
            'seasonalOverride' => 'OpeningHoursSpecification',
            'shippingDestination' => 'DefinedRegion',
            'shippingOrigin' => 'DefinedRegion',
            'shippingRate' => 'MonetaryAmount',
            'transitTime' => 'ServicePeriod',
            'weight' => 'QuantitativeValue',
            'width' => 'QuantitativeValue',
        ],
    ];

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'ShippingService',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|FulfillmentTypeEnum $fulfillmentType an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setFulfillmentType(string|FulfillmentTypeEnum $fulfillmentType): static
    {
        return $this->set('fulfillmentType', self::schemaOrgEnumValue($fulfillmentType, FulfillmentTypeEnum::class, 'fulfillmentType'));
    }

    /**
     * The time between the order and the shipment. Adds the missing types of the period, its business days, and its duration.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $handlingTime
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setHandlingTime(array|JsonLdBuilderInterface $handlingTime): static
    {
        return $this->set('handlingTime', $this->normalizeNestedTypes($handlingTime, 'ServicePeriod', self::PARTS));
    }

    /**
     * Sets the cost and delivery time for each destination, order value, or weight.
     *
     * Adds the missing types of the conditions and of the nodes inside them. A `shippingRate` with `orderPercentage` or
     * `weightPercentage` becomes `ShippingRateSettings`, and any other rate becomes `MonetaryAmount`.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $shippingConditions
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setShippingConditions(array|JsonLdBuilderInterface $shippingConditions): static
    {
        return $this->set('shippingConditions', $this->normalizeNestedTypes($shippingConditions, 'ShippingConditions', self::PARTS));
    }

    /**
     * Adds one set of conditions next to those that are already there. Adds the missing types as setShippingConditions() does.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $shippingConditions
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function addShippingConditions(array|JsonLdBuilderInterface $shippingConditions): static
    {
        return $this->appendValue('shippingConditions', $this->normalizeNestedTypes($shippingConditions, 'ShippingConditions', self::PARTS));
    }

    /**
     * The loyalty program tiers that get this service. Adds the missing types of each tier and of its program in `isTierOf`.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $validForMemberTier
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setValidForMemberTier(array|JsonLdBuilderInterface $validForMemberTier): static
    {
        return $this->set('validForMemberTier', $this->normalizeNestedTypes($validForMemberTier, 'MemberProgramTier', self::PARTS));
    }

    /**
     * Gives a rate with `orderPercentage` or `weightPercentage` the type `ShippingRateSettings` instead of `MonetaryAmount`.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $value
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    protected function defaultTypedValue(array|JsonLdBuilderInterface $value, string $type): array|JsonLdBuilderInterface
    {
        $isPercentage = is_array($value) && (isset($value['orderPercentage']) || isset($value['weightPercentage']));

        /** @var array<string, mixed>|JsonLdBuilderInterface $typed */
        $typed = $this->addDefaultType($value, $type === 'MonetaryAmount' && $isPercentage ? 'ShippingRateSettings' : $type);

        return $typed;
    }
}
