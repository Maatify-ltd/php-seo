<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Common\Service\SchemaLiteral;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Builds a Product. Its price and stock setters fill one offer. For full offers, use only `setOffers()` or `addOffer()`. */
final class ProductJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasSchemaOrgEnumValues;
    use HasTypedValueNormalization;

    /** True after setOffers() or addOffer(). The scalar offer setters then throw, until `offers` is removed. */
    private bool $hasExplicitOffers = false;

    /** True while `offers` holds the offer that setPrice() and the other scalar setters created. */
    private bool $hasImplicitOffer = false;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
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

    public function setSku(string $sku): static
    {
        return $this->set('sku', $sku);
    }

    /** Sets your own ID of the product. A Facebook catalog reads it from here, not from the SKU. */
    public function setProductID(string $productID): static
    {
        return $this->set('productID', $productID);
    }

    public function setGtin(string $gtin): static
    {
        return $this->set('gtin', $gtin);
    }

    public function setMpn(string $mpn): static
    {
        return $this->set('mpn', $mpn);
    }

    public function setColor(string $color): static
    {
        return $this->set('color', $color);
    }

    /**
     * @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $size text such as `XL`, or a `SizeSpecification`
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSize(string|array|JsonLdBuilderInterface $size): static
    {
        return $this->set('size', $this->typeNodesAndKeepText($size, 'SizeSpecification'));
    }

    public function setMaterial(string $material): static
    {
        return $this->set('material', $material);
    }

    public function setPattern(string $pattern): static
    {
        return $this->set('pattern', $pattern);
    }

    /**
     * Text becomes a `ProductGroup` with that `productGroupID`. `ProductGroup` is also the default type of an array.
     *
     * @param string|array<int|string, mixed>|JsonLdBuilderInterface $productGroup
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setIsVariantOf(string|array|JsonLdBuilderInterface $productGroup): static
    {
        /** @var string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $productGroup */
        return $this->set('isVariantOf', $this->normalizeTypedValues($productGroup, 'ProductGroup', 'productGroupID'));
    }

    public function setInProductGroupWithID(string $productGroupID): static
    {
        return $this->set('inProductGroupWithID', $productGroupID);
    }

    /**
     * Text becomes a `Brand` with that name. `Brand` is also the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $brand the name, or a Brand or Organization
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setBrand(string|array|JsonLdBuilderInterface $brand): static
    {
        return $this->set('brand', $this->normalizeTypedValues(is_string($brand) ? ['@type' => 'Brand', 'name' => $brand] : $brand, 'Brand'));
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
     * Text is a category of the site. An object is a `CategoryCode` with `inCodeSet` and `codeValue`, for a Google product
     * category. A list can hold both.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $category
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setCategory(string|array|JsonLdBuilderInterface $category): static
    {
        return $this->set('category', $this->typeNodesAndKeepText($category, 'CategoryCode'));
    }

    /**
     * Google supports only `PeopleAudience`, with `suggestedGender`, `suggestedMinAge`, and `suggestedMaxAge` in years.
     * In place of the two ages, it also accepts `suggestedAge` with `minValue` and `maxValue`.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $audience
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAudience(array|JsonLdBuilderInterface $audience): static
    {
        return $this->set('audience', $this->normalizeTypedValues($audience, 'PeopleAudience'));
    }

    /**
     * Google requires `issuedBy` and `name`, and reads at most 10 certifications.
     * `Certification` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $certification
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setHasCertification(array|JsonLdBuilderInterface $certification): static
    {
        return $this->set('hasCertification', $this->normalizeTypedValues($certification, 'Certification'));
    }

    /** Google supports only `https://schema.org/SexualContentConsideration`. */
    public function setHasAdultConsideration(string $hasAdultConsideration): static
    {
        return $this->set('hasAdultConsideration', $hasAdultConsideration);
    }

    /**
     * Links a 3D model, the only `subjectOf` value that Google documents for a product, at most one per product.
     * Another type needs its own `@type`.
     * `3DModel` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $subjectOf text, also inside a list, is the URL of a `.gltf` or `.glb` file
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSubjectOf(string|array|JsonLdBuilderInterface $subjectOf): static
    {
        $subjectOf = is_array($subjectOf) ? $this->reindexList($subjectOf) : $subjectOf;
        $toNode = static fn(mixed $item): mixed => is_string($item) ? ['encoding' => ['@type' => 'MediaObject', 'contentUrl' => $item]] : $item;
        /** @var array<string, mixed>|list<mixed>|JsonLdBuilderInterface $value */
        $value = is_array($subjectOf) && array_is_list($subjectOf) ? array_map($toNode, $subjectOf) : $toNode($subjectOf);

        return $this->set('subjectOf', $this->normalizeTypedValues($value, '3DModel'));
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /**
     * Sets the currency of the offer.
     *
     * @throws JsonLdBuildException After setOffers() or addOffer(), or when `offers` does not hold one offer array.
     */
    public function setCurrency(string $currency): static
    {
        return $this->setOfferField('priceCurrency', $currency);
    }

    /**
     * The same as setCurrency(), with the name that OfferJsonLdBuilder uses.
     *
     * @throws JsonLdBuildException After setOffers() or addOffer(), or when `offers` does not hold one offer array.
     */
    public function setPriceCurrency(string $currency): static
    {
        return $this->setCurrency($currency);
    }

    /**
     * Stores the price of the offer as text. A float keeps at most six decimals, so pass a text such as `19.99` for an exact price.
     * A text is not checked.
     *
     * @throws SeoInvalidArgumentException When the price is INF or NAN.
     * @throws JsonLdBuildException After setOffers() or addOffer(), or when `offers` does not hold one offer array.
     */
    public function setPrice(int|float|string $price): static
    {
        return $this->setOfferField('price', SchemaLiteral::priceText($price, 'price'));
    }

    /**
     * Writes the `https://schema.org/` URL of the value into the offer.
     *
     * @param string|ItemAvailabilityEnum $schemaAvailability an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. For a value outside Schema.org, use set() of OfferJsonLdBuilder.
     * @throws JsonLdBuildException After setOffers() or addOffer(), or when `offers` does not hold one offer array.
     */
    public function setAvailability(string|ItemAvailabilityEnum $schemaAvailability): static
    {
        return $this->setOfferField('availability', self::schemaOrgEnumValue($schemaAvailability, ItemAvailabilityEnum::class, 'availability'));
    }

    /**
     * Writes the `https://schema.org/` URL of the value into the offer.
     *
     * @param string|OfferItemConditionEnum $schemaCondition an enum case, or its Schema.org name or URL
     * @throws SeoInvalidArgumentException When the value is not one of the enum. For a value outside Schema.org, use set() of OfferJsonLdBuilder.
     * @throws JsonLdBuildException After setOffers() or addOffer(), or when `offers` does not hold one offer array.
     */
    public function setCondition(string|OfferItemConditionEnum $schemaCondition): static
    {
        return $this->setOfferField('itemCondition', self::schemaOrgEnumValue($schemaCondition, OfferItemConditionEnum::class, 'itemCondition'));
    }

    /**
     * The same as setCondition(), with the name that OfferJsonLdBuilder uses.
     *
     * @throws SeoInvalidArgumentException When the value is not one of the enum.
     * @throws JsonLdBuildException After setOffers() or addOffer(), or when `offers` does not hold one offer array.
     */
    public function setItemCondition(string|OfferItemConditionEnum $schemaCondition): static
    {
        return $this->setCondition($schemaCondition);
    }

    /**
     * Sets the URL of the offer, not of the product.
     *
     * @throws JsonLdBuildException After setOffers() or addOffer(), or when `offers` does not hold one offer array.
     */
    public function setOfferUrl(string $url): static
    {
        return $this->setOfferField('url', $url);
    }

    /**
     * Replaces the offers. An empty array removes them. Pass the offers as arguments or as one list.
     * An offer without a type becomes an `Offer`, or an `AggregateOffer` when it has `lowPrice`, `highPrice`, or `offerCount`. Empty
     * offers in a list are left out.
     * After you set offers, setPrice() and the other offer setters throw, until you remove them.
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
        $this->set('offers', count($nodes) === 1 ? $nodes[0] : $nodes);
        $this->hasExplicitOffers = true;

        return $this;
    }

    /**
     * Adds one offer, or a list of them, after the ones that are there. An empty array adds nothing.
     *
     * @param array<int|string, mixed>|JsonLdBuilderInterface $offer
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When setPrice() or another offer setter created the offer. setOffers() replaces that offer.
     */
    public function addOffer(array|JsonLdBuilderInterface $offer): static
    {
        $added = $this->offersToAdd($offer);
        if ($added === []) {
            return $this;
        }

        if ($this->hasImplicitOffer) {
            throw new JsonLdBuildException('Cannot add an offer after setPrice() or another setter that writes into the offer. Set those values on the OfferJsonLdBuilder that you pass to addOffer(), or replace the offer with setOffers().');
        }

        $offers = [...$this->existingValues('offers'), ...$added];
        $this->hasExplicitOffers = true;

        return $this->set('offers', count($offers) === 1 ? $offers[0] : $offers);
    }

    /** Setting `offers` replaces the offer that setPrice() and the other offer setters made. */
    public function set(string $key, mixed $value): static
    {
        if ($key === 'offers') {
            $this->hasImplicitOffer = false;
        }

        return parent::set($key, $value);
    }

    /** Removing `offers` lets you use setPrice() and the other offer setters again after setOffers(). */
    public function remove(string $key): static
    {
        parent::remove($key);

        if ($key === 'offers') {
            $this->hasExplicitOffers = false;
            $this->hasImplicitOffer = false;
        }

        return $this;
    }

    /**
     * Takes the average and the number of reviews, or one AggregateRating as the other builders do.
     *
     * @param float|string|array<string, mixed>|JsonLdBuilderInterface $ratingValue the average as a number or its text, such as `4.5`
     * @param int|null $reviewCount required with an average, and not used with an AggregateRating
     * @throws SeoInvalidArgumentException When the average is a text that is not a number with a dot, or has no review count, or when a list holds null, a boolean, or an unsupported object.
     */
    public function setAggregateRating(float|string|array|JsonLdBuilderInterface $ratingValue, ?int $reviewCount = null): static
    {
        if (is_float($ratingValue) || is_string($ratingValue)) {
            if (is_string($ratingValue) && !SchemaLiteral::isPrice($ratingValue)) {
                throw SeoInvalidArgumentException::invalidValue('ratingValue', 'Expected a number such as 4.5, with a dot.');
            }
            if ($reviewCount === null) {
                throw SeoInvalidArgumentException::emptyField('reviewCount');
            }

            $ratingValue = ['@type' => 'AggregateRating', 'ratingValue' => $ratingValue, 'reviewCount' => $reviewCount];
        }

        return $this->set('aggregateRating', $this->normalizeTypedValues($ratingValue, 'AggregateRating'));
    }

    /**
     * Replaces the reviews. addReview() adds one review from its author, rating, and text.
     * `Review` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }

    /** Adds one review after the ones that the product has. setReview() replaces them. */
    public function addReview(string $author, int|float $rating, string $reviewBody): static
    {
        return $this->appendValue('review', [
            '@type' => 'Review',
            'author' => [
                '@type' => 'Person',
                'name' => $author,
            ],
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => $rating,
            ],
            'reviewBody' => $reviewBody,
        ]);
    }

    /**
     * Writes a field into the implicit offer, and creates that offer when there is none. A single offer array from set() is changed in place.
     *
     * @throws JsonLdBuildException After setOffers() or addOffer(), or when `offers` does not hold one offer array.
     */
    private function setOfferField(string $key, mixed $value): static
    {
        if ($this->hasExplicitOffers) {
            throw new JsonLdBuildException("Cannot set the offer field [{$key}] after setOffers() or addOffer(). Set it on the OfferJsonLdBuilder that you pass to them, or use only the offer methods of this builder.");
        }

        $offer = $this->get('offers');
        $isImplicitOffer = $this->hasImplicitOffer || $offer === null || $offer === [];
        if ($offer === null || $offer === []) {
            $offer = ['@type' => 'Offer'];
        }
        if (!is_array($offer) || is_int(array_key_first($offer))) {
            throw new JsonLdBuildException("Cannot set the offer field [{$key}], because set() stored offers that are not one offer array.");
        }

        $offer[$key] = $value;
        $this->set('offers', $offer);
        $this->hasImplicitOffer = $isImplicitOffer;

        return $this;
    }
}
