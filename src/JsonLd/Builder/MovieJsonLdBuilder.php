<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a Movie, with its director, actors, and rating. */
final class MovieJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Movie',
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
    /**
     * Text becomes a `Person` with that name. `Person` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $director
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setDirector(string|array|JsonLdBuilderInterface $director): static
    {
        return $this->set('director', $this->normalizeTypedValues($director, 'Person'));
    }
    /**
     * Replaces the actors. A text in the list becomes a `Person` with that name. `Person` is also the default type of an array.
     *
     * @param array<string, mixed>|array<int, string|array<string, mixed>|JsonLdBuilderInterface> $actors a list, or one node
     * @throws SeoInvalidArgumentException When an item is not text, an array, or a builder.
     */
    public function setActors(array $actors): static
    {
        /** @var list<array<string, mixed>|JsonLdBuilderInterface> $normalizedActors */
        $normalizedActors = [];
        foreach ($this->requireItems($actors, 'actor') as $actor) {
            $normalizedActors[] = $this->normalizePerson($actor);
        }

        return $this->set('actor', $normalizedActors);
    }
    /**
     * Adds one actor. Text becomes a `Person` with that name. `Person` is also the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $actor
     */
    public function addActor(string|array|JsonLdBuilderInterface $actor): static
    {
        return $this->appendValue('actor', $this->normalizePerson($actor));
    }
    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $productionCompany
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setProductionCompany(string|array|JsonLdBuilderInterface $productionCompany): static
    {
        return $this->set('productionCompany', $this->normalizeTypedValues($productionCompany, 'Organization'));
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    /** A duration in ISO 8601 format, such as `PT1H45M`. The text is not checked. */
    public function setDuration(string $duration): static
    {
        return $this->set('duration', $duration);
    }
    /**
     * @param string|array<int, string> $genre
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setGenre(string|array $genre): static
    {
        return $this->set('genre', $this->requireTexts($genre, 'genre'));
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

    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDateCreated(string $dateCreated): static
    {
        return $this->set('dateCreated', $dateCreated);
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
     * @param string|array<string, mixed>|JsonLdBuilderInterface $person
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    private function normalizePerson(string|array|JsonLdBuilderInterface $person): array|JsonLdBuilderInterface
    {
        return $this->normalizeTypedValue($person, 'Person', 'name');
    }
}
