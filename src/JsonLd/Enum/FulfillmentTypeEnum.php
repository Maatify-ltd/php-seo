<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for how an order reaches the customer. */
enum FulfillmentTypeEnum: string
{
    case FulfillmentTypeCollectionPoint = 'https://schema.org/FulfillmentTypeCollectionPoint';
    case FulfillmentTypeDelivery = 'https://schema.org/FulfillmentTypeDelivery';
    case FulfillmentTypePickupDropoff = 'https://schema.org/FulfillmentTypePickupDropoff';
    case FulfillmentTypePickupInStore = 'https://schema.org/FulfillmentTypePickupInStore';
    case FulfillmentTypeScheduledDelivery = 'https://schema.org/FulfillmentTypeScheduledDelivery';
}
