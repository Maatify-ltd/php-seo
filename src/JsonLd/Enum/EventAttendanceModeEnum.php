<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Enum;

/** The Schema.org values for the way to attend an event. */
enum EventAttendanceModeEnum: string
{
    case MixedEventAttendanceMode = 'https://schema.org/MixedEventAttendanceMode';
    case OfflineEventAttendanceMode = 'https://schema.org/OfflineEventAttendanceMode';
    case OnlineEventAttendanceMode = 'https://schema.org/OnlineEventAttendanceMode';
}
