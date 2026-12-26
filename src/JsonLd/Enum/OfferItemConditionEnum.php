<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for the condition of an offered item. */
enum OfferItemConditionEnum: string
{
    case DamagedCondition = 'https://schema.org/DamagedCondition';
    case NewCondition = 'https://schema.org/NewCondition';
    case RefurbishedCondition = 'https://schema.org/RefurbishedCondition';
    case UsedCondition = 'https://schema.org/UsedCondition';
}
