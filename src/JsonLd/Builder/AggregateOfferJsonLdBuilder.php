<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Common\Service\SchemaLiteral;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;

/** Builds an AggregateOffer: the price range of one product that has several offers. */
final class AggregateOfferJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasSchemaOrgEnumValues;
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'AggregateOffer',
        ]);
    }

    /**
     * Stores the price as text. A float keeps at most six decimals, so pass a text such as `19.99` for an exact price. A text is not checked.
     *
     * @throws SeoInvalidArgumentException When the price is INF or NAN.
     */
    public function setLowPrice(int|float|string $price): static
    {
        return $this->set('lowPrice', SchemaLiteral::priceText($price, 'lowPrice'));
    }

    /**
     * Stores the price as text. A float keeps at most six decimals, so pass a text such as `19.99` for an exact price. A text is not checked.
     *
     * @throws SeoInvalidArgumentException When the price is INF or NAN.
     */
    public function setHighPrice(int|float|string $price): static
    {
        return $this->set('highPrice', SchemaLiteral::priceText($price, 'highPrice'));
    }

    public function setPriceCurrency(string $currency): static
    {
        return $this->set('priceCurrency', $currency);
    }

    public function setOfferCount(int $count): static
    {
        return $this->set('offerCount', $count);
    }

    /**
     * Replaces the offers. An empty array removes them. Pass the offers as arguments or as one list.
     * An offer without a type becomes an `Offer`, or an `AggregateOffer` when it has `lowPrice`, `highPrice`, or `offerCount`. Empty
     * offers in a list are left out.
     *
     * @param array<int|string, mixed>|JsonLdBuilderInterface ...$offers
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setOffers(array|JsonLdBuilderInterface ...$offers): static
    {
        // Unpacking an array with string keys gives those keys to the arguments.
        $offers = array_values($offers);
        if ($offers === []) {
            return $this->remove('offers');
        }

        $nodes = $offers;
        $first = is_array($offers[0]) ? $this->reindexList($offers[0]) : null;
        if (count($offers) === 1 && $first !== null && array_is_list($first)) {
            $nodes = $first;
        }

        $nodes = (array) $this->typeOffers($nodes);
        if ($nodes === []) {
            return $this->remove('offers');
        }

        return $this->set('offers', count($nodes) === 1 ? $nodes[0] : $nodes);
    }

    /**
     * Adds one offer, or a list of them, after the ones that are there. An empty array adds nothing.
     * The default types are the same as in setOffers().
     *
     * @param array<int|string, mixed>|JsonLdBuilderInterface $offer
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function addOffer(array|JsonLdBuilderInterface $offer): static
    {
        $added = $this->offersToAdd($offer);
        if ($added === []) {
            return $this;
        }

        $offers = [...$this->existingValues('offers'), ...$added];

        return $this->set('offers', count($offers) === 1 ? $offers[0] : $offers);
    }

    /**
     * Writes the `https://schema.org/` URL of the value.
     *
     * @param string|ItemAvailabilityEnum $availability an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. Use set() for a value outside Schema.org.
     */
    public function setAvailability(string|ItemAvailabilityEnum $availability): static
    {
        return $this->set('availability', self::schemaOrgEnumValue($availability, ItemAvailabilityEnum::class, 'availability'));
    }
}
