<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for the refund that a customer gets for a returned product. */
enum RefundTypeEnum: string
{
    case ExchangeRefund = 'https://schema.org/ExchangeRefund';
    case FullRefund = 'https://schema.org/FullRefund';
    case StoreCreditRefund = 'https://schema.org/StoreCreditRefund';
}
