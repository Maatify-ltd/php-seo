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
        return $this->set('eventStatus', self::schemaOrgEnumValues($eventStatus, EventStatusTypeEnum::class, 'eventStatus'));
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
    /** @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }
    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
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
    /**
     * Replaces the offers. An empty array removes them.
     *
     * @param array<string, mixed>|list<array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $offers
     */
    public function setOffers(array|JsonLdBuilderInterface $offers): static
    {
        return $this->replaceOffers($offers);
    }

    /**
     * A list is for an event that was rescheduled more than once.
     *
     * @param string|array<int, string> $previousStartDate
     */
    public function setPreviousStartDate(string|array $previousStartDate): static
    {
        return $this->set('previousStartDate', $this->requireTexts($previousStartDate, 'previousStartDate'));
    }
}
