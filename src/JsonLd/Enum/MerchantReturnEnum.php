<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for the kind of a return policy. */
enum MerchantReturnEnum: string
{
    case MerchantReturnFiniteReturnWindow = 'https://schema.org/MerchantReturnFiniteReturnWindow';
    case MerchantReturnNotPermitted = 'https://schema.org/MerchantReturnNotPermitted';
    case MerchantReturnUnlimitedWindow = 'https://schema.org/MerchantReturnUnlimitedWindow';
    case MerchantReturnUnspecified = 'https://schema.org/MerchantReturnUnspecified';
}
