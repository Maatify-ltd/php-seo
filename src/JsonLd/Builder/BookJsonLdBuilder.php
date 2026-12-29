<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a Book, with its author, ISBN, and offers. */
final class BookJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Book',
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
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $author
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAuthor(string|array|JsonLdBuilderInterface $author): static
    {
        return $this->set('author', $this->normalizeTypedValues($author, 'Person'));
    }
    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }
    public function setIsbn(string $isbn): static
    {
        return $this->set('isbn', $isbn);
    }
    /** The Schema.org URL of the format, such as `https://schema.org/Paperback`. A short name is not changed to a URL. */
    public function setBookFormat(string $bookFormat): static
    {
        return $this->set('bookFormat', $bookFormat);
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    public function setNumberOfPages(int $numberOfPages): static
    {
        return $this->set('numberOfPages', $numberOfPages);
    }
    public function setInLanguage(string $inLanguage): static
    {
        return $this->set('inLanguage', $inLanguage);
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
}
