<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasNestedTypeNormalization;
use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\Enum\MerchantReturnEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\JsonLd\Enum\RefundTypeEnum;
use Maatify\Seo\JsonLd\Enum\ReturnFeesEnum;
use Maatify\Seo\JsonLd\Enum\ReturnLabelSourceEnum;
use Maatify\Seo\JsonLd\Enum\ReturnMethodEnum;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Builds a MerchantReturnPolicy: how customers return a product, for a whole store or for one offer. */
final class MerchantReturnPolicyJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasNestedTypeNormalization;
    use HasSchemaOrgEnumValues;

    private const SEASONAL_OVERRIDE = 'MerchantReturnPolicySeasonalOverride';

    /** For each type, the default type of each property that holds nodes. */
    private const PARTS = [
        self::SEASONAL_OVERRIDE => ['restockingFee' => 'MonetaryAmount', 'returnShippingFeesAmount' => 'MonetaryAmount'],
    ];

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'MerchantReturnPolicy',
        ]);
    }

    /**
     * The countries where the product is sold and returned from, as two-letter ISO 3166-1 codes.
     *
     * @param string|array<int, string> $applicableCountry
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setApplicableCountry(string|array $applicableCountry): static
    {
        return $this->set('applicableCountry', $this->requireTexts($applicableCountry, 'applicableCountry'));
    }

    /**
     * The countries that the product is sent back to, as two-letter ISO 3166-1 codes.
     *
     * @param string|array<int, string> $returnPolicyCountry
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setReturnPolicyCountry(string|array $returnPolicyCountry): static
    {
        return $this->set('returnPolicyCountry', $this->requireTexts($returnPolicyCountry, 'returnPolicyCountry'));
    }

    /** The URL of the page that describes the policy. */
    public function setMerchantReturnLink(string $merchantReturnLink): static
    {
        return $this->set('merchantReturnLink', $merchantReturnLink);
    }

    /** The number of days after the delivery in which the product can be returned. */
    public function setMerchantReturnDays(int $merchantReturnDays): static
    {
        return $this->set('merchantReturnDays', $merchantReturnDays);
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|MerchantReturnEnum $returnPolicyCategory an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setReturnPolicyCategory(string|MerchantReturnEnum $returnPolicyCategory): static
    {
        return $this->set('returnPolicyCategory', self::schemaOrgEnumValue($returnPolicyCategory, MerchantReturnEnum::class, 'returnPolicyCategory'));
    }

    /**
     * Writes the `https://schema.org/` URL of each value.
     *
     * @param string|ReturnMethodEnum|array<int, string|ReturnMethodEnum> $returnMethod enum cases, or their Schema.org names or URLs
     * @throws SeoInvalidArgumentException When the list is empty, or a value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setReturnMethod(string|array|ReturnMethodEnum $returnMethod): static
    {
        return $this->set('returnMethod', self::schemaOrgEnumValues($returnMethod, ReturnMethodEnum::class, 'returnMethod'));
    }

    /**
     * Writes the `https://schema.org/` URL of each value.
     *
     * @param string|OfferItemConditionEnum|array<int, string|OfferItemConditionEnum> $itemCondition enum cases, or their Schema.org names or URLs
     * @throws SeoInvalidArgumentException When the list is empty, or a value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setItemCondition(string|array|OfferItemConditionEnum $itemCondition): static
    {
        return $this->set('itemCondition', self::schemaOrgEnumValues($itemCondition, OfferItemConditionEnum::class, 'itemCondition'));
    }

    /**
     * Writes the `https://schema.org/` URL of each value.
     *
     * @param string|RefundTypeEnum|array<int, string|RefundTypeEnum> $refundType enum cases, or their Schema.org names or URLs
     * @throws SeoInvalidArgumentException When the list is empty, or a value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setRefundType(string|array|RefundTypeEnum $refundType): static
    {
        return $this->set('refundType', self::schemaOrgEnumValues($refundType, RefundTypeEnum::class, 'refundType'));
    }

    /**
     * A number is a percentage of the price. A node is a fixed amount.
     * `MonetaryAmount` is the default type of an array.
     *
     * @param int|float|array<string, mixed>|JsonLdBuilderInterface $restockingFee
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setRestockingFee(int|float|array|JsonLdBuilderInterface $restockingFee): static
    {
        return $this->set('restockingFee', is_int($restockingFee) || is_float($restockingFee) ? $restockingFee : $this->normalizeTypedValues($restockingFee, 'MonetaryAmount'));
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|ReturnFeesEnum $returnFees an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setReturnFees(string|ReturnFeesEnum $returnFees): static
    {
        return $this->set('returnFees', self::schemaOrgEnumValue($returnFees, ReturnFeesEnum::class, 'returnFees'));
    }

    /**
     * `MonetaryAmount` is the default type of an array.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $returnShippingFeesAmount
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setReturnShippingFeesAmount(array|JsonLdBuilderInterface $returnShippingFeesAmount): static
    {
        return $this->set('returnShippingFeesAmount', $this->normalizeTypedValues($returnShippingFeesAmount, 'MonetaryAmount'));
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|ReturnLabelSourceEnum $returnLabelSource an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setReturnLabelSource(string|ReturnLabelSourceEnum $returnLabelSource): static
    {
        return $this->set('returnLabelSource', self::schemaOrgEnumValue($returnLabelSource, ReturnLabelSourceEnum::class, 'returnLabelSource'));
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|ReturnFeesEnum $customerRemorseReturnFees an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setCustomerRemorseReturnFees(string|ReturnFeesEnum $customerRemorseReturnFees): static
    {
        return $this->set('customerRemorseReturnFees', self::schemaOrgEnumValue($customerRemorseReturnFees, ReturnFeesEnum::class, 'customerRemorseReturnFees'));
    }

    /**
     * `MonetaryAmount` is the default type of an array.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $customerRemorseReturnShippingFeesAmount
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setCustomerRemorseReturnShippingFeesAmount(array|JsonLdBuilderInterface $customerRemorseReturnShippingFeesAmount): static
    {
        return $this->set('customerRemorseReturnShippingFeesAmount', $this->normalizeTypedValues($customerRemorseReturnShippingFeesAmount, 'MonetaryAmount'));
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|ReturnLabelSourceEnum $customerRemorseReturnLabelSource an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setCustomerRemorseReturnLabelSource(string|ReturnLabelSourceEnum $customerRemorseReturnLabelSource): static
    {
        return $this->set('customerRemorseReturnLabelSource', self::schemaOrgEnumValue($customerRemorseReturnLabelSource, ReturnLabelSourceEnum::class, 'customerRemorseReturnLabelSource'));
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|ReturnFeesEnum $itemDefectReturnFees an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setItemDefectReturnFees(string|ReturnFeesEnum $itemDefectReturnFees): static
    {
        return $this->set('itemDefectReturnFees', self::schemaOrgEnumValue($itemDefectReturnFees, ReturnFeesEnum::class, 'itemDefectReturnFees'));
    }

    /**
     * `MonetaryAmount` is the default type of an array.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $itemDefectReturnShippingFeesAmount
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setItemDefectReturnShippingFeesAmount(array|JsonLdBuilderInterface $itemDefectReturnShippingFeesAmount): static
    {
        return $this->set('itemDefectReturnShippingFeesAmount', $this->normalizeTypedValues($itemDefectReturnShippingFeesAmount, 'MonetaryAmount'));
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|ReturnLabelSourceEnum $itemDefectReturnLabelSource an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setItemDefectReturnLabelSource(string|ReturnLabelSourceEnum $itemDefectReturnLabelSource): static
    {
        return $this->set('itemDefectReturnLabelSource', self::schemaOrgEnumValue($itemDefectReturnLabelSource, ReturnLabelSourceEnum::class, 'itemDefectReturnLabelSource'));
    }

    /**
     * Sets the different policies of special periods, such as a holiday sale. Adds the missing types of each policy and its amounts.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $returnPolicySeasonalOverride
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setReturnPolicySeasonalOverride(array|JsonLdBuilderInterface $returnPolicySeasonalOverride): static
    {
        return $this->set('returnPolicySeasonalOverride', $this->normalizeNestedTypes($returnPolicySeasonalOverride, self::SEASONAL_OVERRIDE, self::PARTS));
    }

    /**
     * Adds a different policy for one period, next to those that are already there.
     *
     * @param string|MerchantReturnEnum $returnPolicyCategory an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the category is not one of the enum.
     */
    public function addSeasonalOverride(string|MerchantReturnEnum $returnPolicyCategory, string $startDate, string $endDate, ?int $merchantReturnDays = null): static
    {
        $override = [
            '@type' => self::SEASONAL_OVERRIDE,
            'returnPolicyCategory' => self::schemaOrgEnumValue($returnPolicyCategory, MerchantReturnEnum::class, 'returnPolicyCategory'),
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];
        if ($merchantReturnDays !== null) {
            $override['merchantReturnDays'] = $merchantReturnDays;
        }

        return $this->appendValue('returnPolicySeasonalOverride', $override);
    }
}
