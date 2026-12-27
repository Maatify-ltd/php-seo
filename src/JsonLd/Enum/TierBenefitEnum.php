<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for the benefits of a loyalty program tier. */
enum TierBenefitEnum: string
{
    case TierBenefitLoyaltyPoints = 'https://schema.org/TierBenefitLoyaltyPoints';
    case TierBenefitLoyaltyPrice = 'https://schema.org/TierBenefitLoyaltyPrice';
    case TierBenefitLoyaltyReturns = 'https://schema.org/TierBenefitLoyaltyReturns';
    case TierBenefitLoyaltyShipping = 'https://schema.org/TierBenefitLoyaltyShipping';
}
