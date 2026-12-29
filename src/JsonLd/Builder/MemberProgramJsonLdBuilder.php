<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasNestedTypeNormalization;
use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\Enum\TierBenefitEnum;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Builds a MemberProgram: the loyalty program of a store, with its tiers and their benefits. */
final class MemberProgramJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasNestedTypeNormalization;
    use HasSchemaOrgEnumValues;

    /** For each type, the default type of each property that holds nodes. */
    private const PARTS = [
        'MemberProgramTier' => ['membershipPointsEarned' => 'QuantitativeValue'],
    ];

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'MemberProgram',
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

    /** The URL of the page where a customer joins the program. */
    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /**
     * Sets the tiers of the program. Adds the missing types of each tier and of its `membershipPointsEarned`.
     *
     * A `hasTierRequirement` that is not text needs its own `@type`: `CreditCard`, `MonetaryAmount` for a minimum of
     * spending, or `UnitPriceSpecification` for a fee.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasTiers
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setHasTiers(array|JsonLdBuilderInterface $hasTiers): static
    {
        return $this->set('hasTiers', $this->normalizeNestedTypes($hasTiers, 'MemberProgramTier', self::PARTS));
    }

    /**
     * Adds a tier next to those that are already there.
     *
     * @param string|TierBenefitEnum|array<int, string|TierBenefitEnum> $hasTierBenefit enum cases, or their Schema.org names or URLs
     * @param int|float|null $membershipPointsEarned the points for each unit of the currency, with the benefit `TierBenefitLoyaltyPoints`
     * @param string|array<string, mixed>|JsonLdBuilderInterface|null $hasTierRequirement what a customer needs to join. A value that is not text needs its own `@type`, as in setHasTiers().
     * @param string|null $url the page where a customer joins the tier
     * @param string|null $id the `@id` that the shipping services and prices of the tier refer to
     * @throws SeoInvalidArgumentException When the list of benefits is empty, or a benefit is not one of the enum. Use setHasTiers() for a value outside Schema.org.
     */
    public function addTier(
        string $name,
        string|array|TierBenefitEnum $hasTierBenefit,
        int|float|null $membershipPointsEarned = null,
        string|array|JsonLdBuilderInterface|null $hasTierRequirement = null,
        ?string $url = null,
        ?string $id = null,
    ): static {
        $optional = [
            '@id' => $id,
            'url' => $url,
            'hasTierRequirement' => $hasTierRequirement,
            'membershipPointsEarned' => $membershipPointsEarned,
        ];

        return $this->appendValue('hasTiers', [
            '@type' => 'MemberProgramTier',
            'name' => $name,
            'hasTierBenefit' => self::schemaOrgEnumValues($hasTierBenefit, TierBenefitEnum::class, 'hasTierBenefit'),
            ...array_filter($optional, static fn(mixed $value): bool => $value !== null),
        ]);
    }
}
