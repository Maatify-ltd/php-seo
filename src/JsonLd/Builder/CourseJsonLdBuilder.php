<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a Course, with its provider and course dates. */
final class CourseJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Course',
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
    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $provider
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setProvider(string|array|JsonLdBuilderInterface $provider): static
    {
        return $this->set('provider', $this->normalizeTypedValues($provider, 'Organization'));
    }
    public function setCourseCode(string $courseCode): static
    {
        return $this->set('courseCode', $courseCode);
    }
    public function setEducationalCredentialAwarded(string $credential): static
    {
        return $this->set('educationalCredentialAwarded', $credential);
    }
    /**
     * `CourseInstance` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $courseInstance
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setHasCourseInstance(array|JsonLdBuilderInterface $courseInstance): static
    {
        return $this->set('hasCourseInstance', $this->normalizeTypedValues($courseInstance, 'CourseInstance'));
    }
    /**
     * Adds one course date. `CourseInstance` is the default type of an array.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $courseInstance
     */
    public function addCourseInstance(array|JsonLdBuilderInterface $courseInstance): static
    {
        return $this->appendValue('hasCourseInstance', $this->defaultTypedValue($courseInstance, 'CourseInstance'));
    }
    /**
     * Replaces the offers. An empty array removes them.
     * An offer without a type becomes an `Offer`, or an `AggregateOffer` when it has `lowPrice`, `highPrice`, or `offerCount`. Empty
     * offers in a list are left out.
     *
     * @param array<string, mixed>|list<array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $offers
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setOffers(array|JsonLdBuilderInterface $offers): static
    {
        return $this->replaceOffers($offers);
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
     * `Review` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }
}
