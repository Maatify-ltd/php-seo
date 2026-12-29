<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a Service, with its provider and the area that it serves. */
final class ServiceJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Service',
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

    public function setServiceType(string $serviceType): static
    {
        return $this->set('serviceType', $serviceType);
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

    /**
     * Text becomes a `Place` with that name. `Place` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $areaServed
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAreaServed(string|array|JsonLdBuilderInterface $areaServed): static
    {
        return $this->set('areaServed', $this->normalizeTypedValues($areaServed, 'Place'));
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
}
