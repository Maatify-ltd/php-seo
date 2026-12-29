<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds an EmployerAggregateRating: how people rate a company as a place to work. */
final class EmployerAggregateRatingJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'EmployerAggregateRating',
        ]);
    }

    /**
     * The company that is rated. Text is its name.
     * `Organization` is the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $itemReviewed
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setItemReviewed(string|array|JsonLdBuilderInterface $itemReviewed): static
    {
        return $this->set('itemReviewed', $this->normalizeTypedValues($itemReviewed, 'Organization'));
    }

    /** A number, a fraction such as `6 / 10`, or a percentage such as `60%`. */
    public function setRatingValue(int|float|string $ratingValue): static
    {
        return $this->set('ratingValue', $ratingValue);
    }

    public function setRatingCount(int $ratingCount): static
    {
        return $this->set('ratingCount', $ratingCount);
    }

    public function setReviewCount(int $reviewCount): static
    {
        return $this->set('reviewCount', $reviewCount);
    }

    /** The highest value of the scale. Readers assume 5 when it is missing. */
    public function setBestRating(int|float|string $bestRating): static
    {
        return $this->set('bestRating', $bestRating);
    }

    /** The lowest value of the scale. Readers assume 1 when it is missing. */
    public function setWorstRating(int|float|string $worstRating): static
    {
        return $this->set('worstRating', $worstRating);
    }
}
