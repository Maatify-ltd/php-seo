<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasNestedTypeNormalization;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Builds a VacationRental: a home that guests book, with its rooms, amenities, and reviews. */
final class VacationRentalJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasNestedTypeNormalization;

    /** For each type, the default type of each property that holds nodes. */
    private const PARTS = [
        'Accommodation' => [
            'amenityFeature' => 'LocationFeatureSpecification',
            'bed' => 'BedDetails',
            'floorSize' => 'QuantitativeValue',
            'occupancy' => 'QuantitativeValue',
        ],
        'Review' => ['author' => 'Person', 'reviewRating' => 'Rating'],
    ];

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'VacationRental',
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

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /** An ID that stays the same in every language and when the content of the listing changes. */
    public function setIdentifier(string $identifier): static
    {
        return $this->set('identifier', $identifier);
    }

    /** The kind of the listing, such as `Apartment`, `Cabin`, or `Villa`. */
    public function setAdditionalType(string $additionalType): static
    {
        return $this->set('additionalType', $additionalType);
    }

    /**
     * @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }

    /**
     * Text becomes a `Brand` with that name. `Brand` is also the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $brand
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setBrand(string|array|JsonLdBuilderInterface $brand): static
    {
        return $this->set('brand', $this->normalizeTypedValues($brand, 'Brand'));
    }

    /**
     * `PostalAddress` is the default type of an array.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $address
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAddress(array|JsonLdBuilderInterface $address): static
    {
        return $this->set('address', $this->normalizeTypedValues($address, 'PostalAddress'));
    }

    /** Google needs at least five decimal places. Pass text to keep the zeros at the end, such as `30.04440`. */
    public function setGeo(float|string $latitude, float|string $longitude): static
    {
        return $this->set('geo', [
            '@type' => 'GeoCoordinates',
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
    }

    /** The earliest check-in time in ISO 8601 format, such as `14:30:00+02:00`. */
    public function setCheckinTime(string $checkinTime): static
    {
        return $this->set('checkinTime', $checkinTime);
    }

    /** The latest check-out time in ISO 8601 format, such as `11:00:00+02:00`. */
    public function setCheckoutTime(string $checkoutTime): static
    {
        return $this->set('checkoutTime', $checkoutTime);
    }

    /**
     * The languages that the host speaks, as BCP 47 codes such as `en-US`.
     *
     * @param string|array<int, string> $knowsLanguage
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setKnowsLanguage(string|array $knowsLanguage): static
    {
        return $this->set('knowsLanguage', $this->requireTexts($knowsLanguage, 'knowsLanguage'));
    }

    /**
     * Sets the home itself: its guests, beds, rooms, size, and amenities. Adds the missing types of the home and of the nodes inside it.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $containsPlace
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setContainsPlace(array|JsonLdBuilderInterface $containsPlace): static
    {
        return $this->set('containsPlace', $this->normalizeNestedTypes($containsPlace, 'Accommodation', self::PARTS));
    }

    /**
     * `AggregateRating` is the default type of an array.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $aggregateRating
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /**
     * Adds the missing types of each review, its rating, and its author. An author that is text stays text.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeNestedTypes($review, 'Review', self::PARTS));
    }

    /**
     * Adds a review next to those that are already there. Adds the missing types as setReview() does.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $review
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function addReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->appendValue('review', $this->normalizeNestedTypes($review, 'Review', self::PARTS));
    }
}
