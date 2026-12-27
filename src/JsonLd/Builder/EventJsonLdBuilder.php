<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;
use Maatify\Seo\JsonLd\Enum\EventAttendanceModeEnum;
use Maatify\Seo\JsonLd\Enum\EventStatusTypeEnum;

/** Builds an Event, with its dates, place, and tickets. */
final class EventJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasSchemaOrgEnumValues;
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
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
    public function setStartDate(string $startDate): static
    {
        return $this->set('startDate', $startDate);
    }
    public function setEndDate(string $endDate): static
    {
        return $this->set('endDate', $endDate);
    }
    /**
     * Writes the `https://schema.org/` URL of each value.
     *
     * A list is for an event with more than one status, such as moved online and rescheduled.
     *
     * @param string|EventStatusTypeEnum|array<int, string|EventStatusTypeEnum> $eventStatus an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the list is empty, or a value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setEventStatus(string|array|EventStatusTypeEnum $eventStatus): static
    {
        if ($eventStatus === []) {
            throw SeoInvalidArgumentException::emptyField('eventStatus');
        }

        $url = static fn(string|EventStatusTypeEnum $value): string => self::schemaOrgEnumValue($value, EventStatusTypeEnum::class, 'eventStatus');

        return $this->set('eventStatus', is_array($eventStatus) ? array_map($url, array_values($eventStatus)) : $url($eventStatus));
    }
    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|EventAttendanceModeEnum $eventAttendanceMode an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setEventAttendanceMode(string|EventAttendanceModeEnum $eventAttendanceMode): static
    {
        return $this->set('eventAttendanceMode', self::schemaOrgEnumValue($eventAttendanceMode, EventAttendanceModeEnum::class, 'eventAttendanceMode'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $location */
    public function setLocation(string|array|JsonLdBuilderInterface $location): static
    {
        return $this->set('location', $this->normalizeTypedValues($location, 'Place'));
    }
    /** @param string|array<int, string>|array<string, mixed>|JsonLdBuilderInterface $image */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $image);
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $organizer */
    public function setOrganizer(string|array|JsonLdBuilderInterface $organizer): static
    {
        return $this->set('organizer', $this->normalizeTypedValues($organizer, 'Organization'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $performer */
    public function setPerformer(string|array|JsonLdBuilderInterface $performer): static
    {
        return $this->set('performer', $this->normalizeTypedValues($performer, 'Person'));
    }
    /** @param array<string, mixed>|list<array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $offers */
    public function setOffers(array|JsonLdBuilderInterface $offers): static
    {
        return $this->set('offers', $offers);
    }

    /**
     * A list is for an event that was rescheduled more than once.
     *
     * @param string|array<int, string> $previousStartDate
     */
    public function setPreviousStartDate(string|array $previousStartDate): static
    {
        return $this->set('previousStartDate', $previousStartDate);
    }
}
