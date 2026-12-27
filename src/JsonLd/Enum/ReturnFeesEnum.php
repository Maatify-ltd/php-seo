<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for the fees of returning a product. */
enum ReturnFeesEnum: string
{
    case FreeReturn = 'https://schema.org/FreeReturn';
    case OriginalShippingFees = 'https://schema.org/OriginalShippingFees';
    case RestockingFees = 'https://schema.org/RestockingFees';
    case ReturnFeesCustomerResponsibility = 'https://schema.org/ReturnFeesCustomerResponsibility';
    case ReturnShippingFees = 'https://schema.org/ReturnShippingFees';
}
