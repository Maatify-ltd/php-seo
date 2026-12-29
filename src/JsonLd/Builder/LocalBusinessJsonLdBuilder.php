<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasPostalAddress;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a LocalBusiness: a shop or office, with its address and opening hours. */
final class LocalBusinessJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasPostalAddress;
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }
    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }
    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $logo the URL, or an `ImageObject`
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setLogo(string|array|JsonLdBuilderInterface $logo): static
    {
        return $this->set('logo', $this->typeNodesAndKeepText($logo, 'ImageObject'));
    }
    /**
     * @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    public function setTelephone(string $telephone): static
    {
        return $this->set('telephone', $telephone);
    }
    public function setEmail(string $email): static
    {
        return $this->set('email', $email);
    }

    /**
     * `PostalAddress` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $address
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAddress(array|JsonLdBuilderInterface $address): static
    {
        return $this->set('address', $this->normalizeTypedValues($address, 'PostalAddress'));
    }

    public function setGeo(float|string $latitude, float|string $longitude): static
    {
        return $this->set('geo', [
            '@type' => 'GeoCoordinates',
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
    }

    /**
     * Opening hours in the Schema.org format, such as `Mo-Fr 09:00-17:00`. The text is not checked.
     *
     * @param array<int, string> $openingHours
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setOpeningHours(array $openingHours): static
    {
        return $this->set('openingHours', $this->requireTexts($openingHours, 'openingHours'));
    }

    /** Opening hours in the Schema.org format, such as `Mo-Fr 09:00-17:00`. The text is not checked. */
    public function addOpeningHours(string $openingHours): static
    {
        return $this->appendValue('openingHours', $openingHours);
    }

    public function setPriceRange(string $priceRange): static
    {
        return $this->set('priceRange', $priceRange);
    }

    /**
     * @param array<int, string> $sameAs
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSameAs(array $sameAs): static
    {
        return $this->set('sameAs', $this->requireTexts($sameAs, 'sameAs'));
    }

    public function addSameAs(string $url): static
    {
        return $this->appendValue('sameAs', $url);
    }

    /**
     * `AggregateRating` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /**
     * `OpeningHoursSpecification` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $openingHoursSpecification
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setOpeningHoursSpecification(array|JsonLdBuilderInterface $openingHoursSpecification): static
    {
        return $this->set('openingHoursSpecification', $this->normalizeTypedValues($openingHoursSpecification, 'OpeningHoursSpecification'));
    }

    /**
     * `Review` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }

    /**
     * `LocalBusiness` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $department
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setDepartment(array|JsonLdBuilderInterface $department): static
    {
        return $this->set('department', $this->normalizeTypedValues($department, 'LocalBusiness'));
    }

    /** The URL of the menu. Schema.org defines this for food establishments, so also set a type such as `Restaurant` with `set('@type', ...)`. */
    public function setMenu(string $menu): static
    {
        return $this->set('menu', $menu);
    }

    /**
     * Schema.org defines this for food establishments, so also set a type such as `Restaurant` with `set('@type', ...)`.
     *
     * @param string|array<int, string> $servesCuisine
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setServesCuisine(string|array $servesCuisine): static
    {
        return $this->set('servesCuisine', $this->requireTexts($servesCuisine, 'servesCuisine'));
    }
}
