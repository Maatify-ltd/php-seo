<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for the status of an event. */
enum EventStatusTypeEnum: string
{
    case EventCancelled = 'https://schema.org/EventCancelled';
    case EventMovedOnline = 'https://schema.org/EventMovedOnline';
    case EventPostponed = 'https://schema.org/EventPostponed';
    case EventRescheduled = 'https://schema.org/EventRescheduled';
    case EventScheduled = 'https://schema.org/EventScheduled';
}
