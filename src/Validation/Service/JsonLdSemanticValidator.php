<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\SchemaLiteral;
use Maatify\Seo\Validation\DTO\SeoValidationIssueDTO;

/**
 * Checks the properties of Product, Offer, AggregateOffer, and ProductGroup nodes, and the prices, currencies, ratings,
 * and dates of every node. SeoMetaValidator calls it for you.
 */
final class JsonLdSemanticValidator
{
    /**
     * Entity types this validator can compare, with their Schema.org parents inside the same set.
     * Any other type may be a subtype of an allowed one, so it is never reported as out of range.
     */
    private const KNOWN_TYPES = [
        'AggregateOffer' => ['Offer'],
        'AggregateRating' => [],
        'Brand' => [],
        'CategoryCode' => ['DefinedTerm'],
        'DefinedTerm' => [],
        'Demand' => [],
        'ImageObject' => [],
        'Offer' => [],
        'OfferForLease' => ['Offer'],
        'OfferForPurchase' => ['Offer'],
        'Organization' => [],
        'Person' => [],
        'PhysicalActivityCategory' => [],
        'Product' => [],
        'ProductGroup' => ['Product'],
        'ProductModel' => ['Product'],
        'PropertyValue' => [],
        'QuantitativeValue' => [],
        'Review' => [],
        'SizeSpecification' => [],
        'TextObject' => [],
        'Thing' => [],
    ];

    private const PRICE_PROPERTIES = ['price', 'lowPrice', 'highPrice', 'minPrice', 'maxPrice'];
    private const DATE_PROPERTIES = [
        'birthDate', 'dateCreated', 'dateModified', 'datePosted', 'datePublished', 'endDate', 'expires', 'foundingDate',
        'previousStartDate', 'priceValidUntil', 'startDate', 'uploadDate', 'validFrom', 'validThrough',
    ];

    /** Properties that hold only text, a number, a date, or a URL, whatever node they are in. */
    private const TEXT_PROPERTIES = [
        'addressLocality', 'alternateName', 'articleBody', 'articleSection', 'availability', 'bestRating', 'color',
        'contentUrl', 'copyrightYear', 'currency', 'email', 'embedUrl', 'gtin', 'gtin12', 'gtin13', 'gtin14', 'gtin8', 'headline',
        'inProductGroupWithID', 'isbn', 'itemCondition', 'latitude', 'longitude', 'mpn', 'name', 'numberOfPages', 'offerCount',
        'openingHours', 'position',
        'postalCode', 'priceCurrency', 'priceRange', 'productGroupID', 'productID', 'ratingCount', 'ratingValue',
        'reviewBody', 'reviewCount', 'sameAs', 'sku', 'streetAddress', 'telephone', 'url', 'worstRating',
    ];

    /**
     * Whether the property at the end of a field path, such as `jsonLd.offers.0.price`, cannot hold a node.
     *
     * @internal
     */
    public static function holdsOnlyText(string $field): bool
    {
        $property = preg_match('/([^.]+)(?:\.(?:\d+|@list|@set))*\z/', $field, $parts) === 1 ? $parts[1] : '';

        return in_array($property, [...self::TEXT_PROPERTIES, ...self::PRICE_PROPERTIES, ...self::DATE_PROPERTIES], true);
    }

    /**
     * Adds the problems of one node to $issues. The nodes inside it are not checked, only that their type fits the property.
     *
     * @param array<array-key, mixed> $node
     * @param string $field the path of the node, which starts the field of each issue, such as `jsonLd.offers`
     * @param list<SeoValidationIssueDTO> $issues
     */
    public static function validate(array $node, string $field, array &$issues): void
    {
        $types = self::normalizedTypes($node['@type'] ?? null);
        $nodeIssues = [];

        // A ProductGroup is also a Product, and an AggregateOffer is also an Offer.
        // The parent check runs once, and the subtype check covers only the properties that the subtype adds.
        if (array_intersect(['Product', 'ProductGroup'], $types) !== []) {
            self::validateProduct($node, $field, $nodeIssues);
        }

        if (array_intersect(['Offer', 'AggregateOffer'], $types) !== []) {
            self::validateOffer($node, $field, $nodeIssues);
        }

        if (in_array('AggregateOffer', $types, true)) {
            self::validateAggregateOffer($node, $field, $nodeIssues);
        }

        if (in_array('ProductGroup', $types, true)) {
            self::validateProductGroup($node, $field, $nodeIssues);
        }

        self::validateLiterals($node, $field, $nodeIssues);
        // The Rating of `contentRating` is an audience label such as PG-13, and that of `certificationRating` a class such as A+.
        if (array_intersect(['Rating', 'AggregateRating', 'EmployerAggregateRating'], $types) !== [] && preg_match('/\.(?:contentRating|certificationRating)(?:\.(?:\d+|@list|@set))*\z/', $field) !== 1) {
            self::validateRating($node, $field, $nodeIssues);
        }

        // Two types may declare the same property, so each may find the same problem.
        $uniqueIssues = [];
        foreach ($nodeIssues as $issue) {
            $uniqueIssues[$issue->code . ' ' . $issue->field . ' ' . $issue->message] = $issue;
        }

        array_push($issues, ...array_values($uniqueIssues));
    }

    /**
     * Reports, in any node, INF and NAN, blank texts, and prices, currency codes, and dates in a wrong form. A blank value or a
     * wrong date type that $issues already has for the same field is not reported again.
     *
     * @param array<array-key, mixed> $node
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateLiterals(array $node, string $field, array &$issues): void
    {
        // The property checks of the node may have reported a field.
        $reported = array_fill_keys(array_map(static fn(SeoValidationIssueDTO $issue): string => $issue->field ?? '', $issues), true);
        foreach ($node as $property => $value) {
            $name = $property;
            if (is_array($value) && ($container = self::containerKeyword($value)) !== null) {
                $value = $value[$container];
                $name .= '.' . $container;
            }

            $isList = is_array($value) && array_is_list($value);
            foreach ($isList ? $value : [$value] as $key => $item) {
                $itemField = $field . '.' . $name . ($isList ? '.' . $key : '');
                if (is_float($item) && !is_finite($item)) {
                    self::invalidProperty($issues, $itemField, 'The value is INF or NAN, which JSON cannot hold.');
                    continue;
                }

                if (in_array($property, self::DATE_PROPERTIES, true) && (is_int($item) || is_float($item) || is_bool($item)) && !self::isYear($item)) {
                    if (!isset($reported[$itemField])) {
                        self::invalidProperty($issues, $itemField, 'A date should be text in the ISO 8601 format, such as 2026-01-31, not a number or a boolean. For a Unix timestamp, use date(DATE_ATOM, $timestamp).');
                    }
                    continue;
                }

                $text = is_string($item) || is_int($item) || is_float($item) ? trim((string) $item) : '';
                $text = BlankText::isBlank($text) ? '' : $text;
                if ($text === '' && !(is_string($item) && in_array($property, [...self::PRICE_PROPERTIES, 'priceCurrency'], true))) {
                    if (is_string($item) && !str_starts_with((string) $name, '@') && !isset($reported[$itemField])) {
                        $issues[] = new SeoValidationIssueDTO('json_ld_blank_value', 'warning', 'The value is blank, so the property says nothing. Leave the property out, or give it a value.', $itemField);
                    }
                    continue;
                }

                if (in_array($property, self::PRICE_PROPERTIES, true) && (is_string($item) ? !SchemaLiteral::isPrice($text) : $item < 0)) {
                    self::invalidProperty($issues, $itemField, 'A price should be a number such as 19.99: digits with a dot, and no currency or thousands separator.');
                } elseif ($property === 'priceCurrency' && is_string($item) && !SchemaLiteral::isCurrencyCode($text)) {
                    self::invalidProperty($issues, $itemField, 'priceCurrency should be a three-letter ISO 4217 code such as USD.');
                } elseif (in_array($property, self::DATE_PROPERTIES, true) && is_string($item) && !SchemaLiteral::isDate($text)) {
                    self::invalidProperty($issues, $itemField, 'A date should be a calendar date in the ISO 8601 format, such as 2026-01-31 or 2026-01-31T09:00:00+02:00.');
                }
            }
        }
    }

    /**
     * Google reads a rating without bestRating and worstRating on a scale from 1 to 5, and also accepts "60%" and "6/10".
     *
     * @param array<array-key, mixed> $node
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateRating(array $node, string $field, array &$issues): void
    {
        $value = $node['ratingValue'] ?? null;
        $best = $node['bestRating'] ?? 5;
        $worst = $node['worstRating'] ?? 1;
        // validateLiterals() reports INF and NAN.
        if (!is_string($value) && !is_int($value) && !(is_float($value) && is_finite($value)) || BlankText::isBlank((string) $value)) {
            return;
        }

        if (preg_match('#\A\s*([\d.]+)\s*(?:%|/\s*([\d.]+))\s*\z#', (string) $value, $parts) === 1) {
            [$value, $best, $worst] = [$parts[1], $parts[2] ?? 100, 0];
        }

        if (!is_numeric($value)) {
            self::invalidProperty($issues, $field . '.ratingValue', 'ratingValue should be a number such as 4.5.');
        } elseif ((is_numeric($best) && $value > $best) || (is_numeric($worst) && $value < $worst)) {
            self::invalidProperty($issues, $field . '.ratingValue', 'ratingValue is outside the rating scale. Without bestRating and worstRating, the scale is 1 to 5.');
        }
    }

    /**
     * @param array<array-key, mixed> $node
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateProduct(array $node, string $field, array &$issues): void
    {
        foreach ($node as $property => $value) {
            switch ($property) {
                case 'name':
                    self::validateProperty($issues, $value, $field . '.name', ['Text']);
                    break;
                case 'description':
                    self::validateProperty($issues, $value, $field . '.description', ['Text', 'TextObject']);
                    break;
                case 'sku':
                    self::validateProperty($issues, $value, $field . '.sku', ['Identifier']);
                    break;
                case 'productID':
                    self::validateProperty($issues, $value, $field . '.productID', ['Identifier']);
                    break;
                case 'gtin':
                    self::validateProperty($issues, $value, $field . '.gtin', ['Identifier', 'URL']);
                    break;
                case 'mpn':
                    self::validateProperty($issues, $value, $field . '.mpn', ['Identifier']);
                    break;
                case 'brand':
                    self::validateProperty($issues, $value, $field . '.brand', ['Brand', 'Organization']);
                    break;
                case 'image':
                    self::validateProperty($issues, $value, $field . '.image', ['ImageObject', 'URL']);
                    break;
                case 'category':
                    self::validateProperty($issues, $value, $field . '.category', ['CategoryCode', 'PhysicalActivityCategory', 'Text', 'Thing', 'URL']);
                    break;
                case 'url':
                    self::validateProperty($issues, $value, $field . '.url', ['URL']);
                    break;
                case 'color':
                    self::validateProperty($issues, $value, $field . '.color', ['Text']);
                    break;
                case 'size':
                    self::validateProperty($issues, $value, $field . '.size', ['DefinedTerm', 'QuantitativeValue', 'SizeSpecification', 'Identifier']);
                    break;
                case 'material':
                    self::validateProperty($issues, $value, $field . '.material', ['Product', 'Text', 'URL']);
                    break;
                case 'pattern':
                    self::validateProperty($issues, $value, $field . '.pattern', ['DefinedTerm', 'Text']);
                    break;
                case 'offers':
                    self::validateProperty($issues, $value, $field . '.offers', ['Demand', 'Offer', 'AggregateOffer', 'OfferForLease', 'OfferForPurchase']);
                    break;
                case 'aggregateRating':
                    self::validateProperty($issues, $value, $field . '.aggregateRating', ['AggregateRating']);
                    break;
                case 'review':
                    self::validateProperty($issues, $value, $field . '.review', ['Review']);
                    break;
                case 'isVariantOf':
                    self::validateProperty($issues, $value, $field . '.isVariantOf', ['ProductGroup', 'ProductModel']);
                    break;
                case 'inProductGroupWithID':
                    self::validateProperty($issues, $value, $field . '.inProductGroupWithID', ['Identifier']);
                    break;
            }
        }
    }

    /**
     * @param array<array-key, mixed> $node
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateOffer(array $node, string $field, array &$issues): void
    {
        foreach ($node as $property => $value) {
            switch ($property) {
                case 'price':
                    self::validateProperty($issues, $value, $field . '.price', ['Number', 'Text']);
                    break;
                case 'priceCurrency':
                    self::validateProperty($issues, $value, $field . '.priceCurrency', ['Text']);
                    break;
                case 'availability':
                    self::validateProperty($issues, $value, $field . '.availability', ['ItemAvailability']);
                    break;
                case 'url':
                    self::validateProperty($issues, $value, $field . '.url', ['URL']);
                    break;
                case 'validFrom':
                    self::validateProperty($issues, $value, $field . '.validFrom', ['Date', 'DateTime']);
                    break;
                case 'priceValidUntil':
                    self::validateProperty($issues, $value, $field . '.priceValidUntil', ['Date']);
                    break;
                case 'itemCondition':
                    self::validateProperty($issues, $value, $field . '.itemCondition', ['OfferItemCondition']);
                    break;
                case 'seller':
                    self::validateProperty($issues, $value, $field . '.seller', ['Organization', 'Person']);
                    break;
            }
        }
    }

    /**
     * @param array<array-key, mixed> $node
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateAggregateOffer(array $node, string $field, array &$issues): void
    {
        foreach ($node as $property => $value) {
            switch ($property) {
                case 'lowPrice':
                    self::validateProperty($issues, $value, $field . '.lowPrice', ['Number', 'Text']);
                    break;
                case 'highPrice':
                    self::validateProperty($issues, $value, $field . '.highPrice', ['Number', 'Text']);
                    break;
                case 'offerCount':
                    self::validateProperty($issues, $value, $field . '.offerCount', ['Integer']);
                    break;
                case 'offers':
                    self::validateProperty($issues, $value, $field . '.offers', ['Demand', 'Offer', 'AggregateOffer', 'OfferForLease', 'OfferForPurchase']);
                    break;
            }
        }
    }

    /**
     * @param array<array-key, mixed> $node
     * @param list<SeoValidationIssueDTO> $issues
     */
    private static function validateProductGroup(array $node, string $field, array &$issues): void
    {
        foreach ($node as $property => $value) {
            switch ($property) {
                case 'productGroupID':
                    self::validateProperty($issues, $value, $field . '.productGroupID', ['Identifier']);
                    break;
                case 'variesBy':
                    self::validateProperty($issues, $value, $field . '.variesBy', ['DefinedTerm', 'PropertyValue', 'Text']);
                    break;
                case 'hasVariant':
                    self::validateProperty($issues, $value, $field . '.hasVariant', ['Product']);
                    break;
            }
        }
    }

    /**
     * Checks a value, or each value of a list, against the types that the property allows. The type `Identifier` is a name of
     * this class for text or an integer.
     *
     * @param list<SeoValidationIssueDTO> $issues
     * @param list<string> $allowedTypes
     */
    private static function validateProperty(array &$issues, mixed $value, string $field, array $allowedTypes): void
    {
        if (is_array($value) && array_is_list($value)) {
            if ($value === []) {
                self::invalidProperty($issues, $field, 'Repeated JSON-LD properties should be non-empty numeric lists.');
                return;
            }

            foreach ($value as $key => $item) {
                self::validatePropertyValue($issues, $item, $field . '.' . $key, $allowedTypes);
            }

            return;
        }

        self::validatePropertyValue($issues, $value, $field, $allowedTypes);
    }

    /**
     * @param list<SeoValidationIssueDTO> $issues
     * @param list<string> $allowedTypes
     */
    private static function validatePropertyValue(array &$issues, mixed $value, string $field, array $allowedTypes): void
    {
        if (is_array($value)) {
            if ($value === [] || array_is_list($value)) {
                self::invalidProperty($issues, $field, 'JSON-LD property value has an invalid shape.');
                return;
            }

            $container = self::containerKeyword($value);
            if ($container !== null) {
                if ($value[$container] !== []) {
                    self::validateProperty($issues, $value[$container], $field . '.' . $container, $allowedTypes);
                }

                return;
            }

            if (self::isValueObject($value)) {
                if (!self::containsScalarType($allowedTypes)) {
                    self::invalidProperty($issues, $field, self::unexpectedValueMessage($allowedTypes));
                } elseif ($value['@value'] === null && ($value['@type'] ?? null) !== '@json') {
                    self::invalidProperty($issues, $field . '.@value', 'A JSON-LD @value of null gives the property no value, unless its @type is @json.');
                }

                return;
            }

            if (!self::hasValidType($value)) {
                return;
            }

            if (self::matchesNodeType($value['@type'], $allowedTypes)) {
                return;
            }

            if (self::containsNodeType($allowedTypes)) {
                self::invalidRelationship($issues, $field, 'JSON-LD node type is outside the property range.');
                return;
            }

            self::invalidProperty($issues, $field, 'JSON-LD property expects a scalar value.');
            return;
        }

        if (self::matchesScalar($value, $allowedTypes)) {
            return;
        }

        self::invalidProperty($issues, $field, self::unexpectedValueMessage($allowedTypes));
    }

    /** @param list<string> $allowedTypes */
    private static function unexpectedValueMessage(array $allowedTypes): string
    {
        return 'JSON-LD property value does not match its declared representation. Expected ' . implode(', ', str_replace('Identifier', 'Text', $allowedTypes)) . '.';
    }

    /** A year can be the integer 1999. A larger number is usually a Unix timestamp, which is not a date in JSON-LD. */
    private static function isYear(mixed $value): bool
    {
        return is_int($value) && $value >= 1000 && $value <= 9999;
    }

    /**
     * A JSON-LD value object holds a literal; its @type names a datatype, not an entity type.
     *
     * @internal
     * @param array<array-key, mixed> $value
     */
    public static function isValueObject(array $value): bool
    {
        return array_key_exists('@value', $value)
            && array_diff(array_keys($value), ['@value', '@type', '@language', '@direction', '@index', '@context']) === [];
    }

    /**
     * Returns `@list` or `@set` when the value is only a container for the values of a property.
     *
     * @internal
     * @param array<array-key, mixed> $value
     */
    public static function containerKeyword(array $value): ?string
    {
        foreach (['@list', '@set'] as $keyword) {
            if (array_key_exists($keyword, $value) && array_diff(array_keys($value), [$keyword, '@index']) === []) {
                return $keyword;
            }
        }

        return null;
    }

    /** @param array<array-key, mixed> $node */
    private static function hasValidType(array $node): bool
    {
        if (!array_key_exists('@type', $node)) {
            return false;
        }

        return self::isValidType($node['@type']);
    }

    private static function isValidType(mixed $type): bool
    {
        if (is_string($type)) {
            return trim($type) !== '';
        }

        if (!is_array($type) || $type === [] || !array_is_list($type)) {
            return false;
        }

        foreach ($type as $item) {
            if (!is_string($item) || trim($item) === '') {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> */
    private static function normalizedTypes(mixed $type): array
    {
        if (is_string($type)) {
            return [self::normalizeType($type)];
        }

        if (!is_array($type) || !array_is_list($type)) {
            return [];
        }

        $types = [];
        foreach ($type as $item) {
            if (is_string($item)) {
                $types[] = self::normalizeType($item);
            }
        }

        return $types;
    }

    private static function normalizeType(string $type): string
    {
        $type = trim($type);
        if (preg_match('#^https?://schema\.org/(.+)$#', $type, $matches) === 1) {
            return $matches[1];
        }

        return $type;
    }

    /** @param list<string> $allowedTypes */
    private static function matchesNodeType(mixed $type, array $allowedTypes): bool
    {
        if (!self::containsNodeType($allowedTypes)) {
            return false;
        }

        if (in_array('Thing', $allowedTypes, true)) {
            return true;
        }

        foreach (self::normalizedTypes($type) as $normalizedType) {
            $parents = self::KNOWN_TYPES[$normalizedType] ?? null;
            if ($parents === null || array_intersect([$normalizedType, ...$parents], $allowedTypes) !== []) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $allowedTypes */
    private static function containsNodeType(array $allowedTypes): bool
    {
        foreach ($allowedTypes as $allowedType) {
            if (!self::isScalarType($allowedType)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $allowedTypes */
    private static function containsScalarType(array $allowedTypes): bool
    {
        foreach ($allowedTypes as $allowedType) {
            if (self::isScalarType($allowedType)) {
                return true;
            }
        }

        return false;
    }

    private static function isScalarType(string $type): bool
    {
        return in_array($type, ['Text', 'Identifier', 'Number', 'Integer', 'URL', 'Date', 'DateTime', 'ItemAvailability', 'OfferItemCondition'], true);
    }

    /** @param list<string> $allowedTypes */
    private static function matchesScalar(mixed $value, array $allowedTypes): bool
    {
        // The validator does not run the code of such an object, so it cannot know the value.
        if ($value instanceof \JsonSerializable) {
            return true;
        }

        foreach ($allowedTypes as $allowedType) {
            // An ID from a database is often an integer.
            if (($allowedType === 'Text' && is_string($value)) || ($allowedType === 'Identifier' && (is_string($value) || is_int($value)))) {
                return true;
            }

            if (in_array($allowedType, ['Date', 'DateTime'], true) && self::isYear($value)) {
                return true;
            }

            if (in_array($allowedType, ['URL', 'Date', 'DateTime', 'ItemAvailability', 'OfferItemCondition'], true)
                && is_string($value)
                && trim($value) !== '') {
                return true;
            }

            if ($allowedType === 'Number' && (is_int($value) || is_float($value))) {
                return true;
            }

            if ($allowedType === 'Integer' && (is_int($value) || (is_string($value) && ctype_digit(trim($value))))) {
                return true;
            }
        }

        return false;
    }

    /** @param list<SeoValidationIssueDTO> $issues */
    private static function invalidProperty(array &$issues, string $field, string $message): void
    {
        $issues[] = new SeoValidationIssueDTO('json_ld_invalid_property', 'error', $message, $field);
    }

    /** @param list<SeoValidationIssueDTO> $issues */
    private static function invalidRelationship(array &$issues, string $field, string $message): void
    {
        $issues[] = new SeoValidationIssueDTO('json_ld_invalid_relationship', 'error', $message, $field);
    }
}
