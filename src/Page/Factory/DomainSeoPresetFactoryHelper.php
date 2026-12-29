<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Factory;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ImageSize;
use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\Common\Service\OptionNames;
use Maatify\Seo\Common\Service\SchemaLiteral;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasSchemaOrgEnumValues;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;

/**
 * Reads and checks the data and options of the page presets. A wrong value throws SeoInvalidArgumentException with its name.
 *
 * @internal
 */
final class DomainSeoPresetFactoryHelper
{
    use HasSchemaOrgEnumValues;

    /** The options of every page preset. The usage guide describes them. */
    private const OPTIONS = [
        'canonicalUrl', 'canonicalBaseUrl', 'canonicalPath', 'queryParams', 'allowedQueryParams', 'robots', 'imageUrl', 'imageAlt', 'siteName',
        'locale', 'openGraphType', 'twitterCard', 'twitterSite', 'twitterCreator', 'breadcrumbs', 'extraSchemas', 'hreflang', 'facebookAppId',
        'imageWidth', 'imageHeight', 'alternateLocales', 'crawlerRobots',
    ];

    /** Options whose name can also be a value of an author, an offer, or a contact. */
    private const RECORD_NAMES = ['imageUrl', 'imageAlt', 'imageWidth', 'imageHeight', 'siteName', 'locale', 'twitterSite', 'twitterCreator', 'facebookAppId'];

    /**
     * Throws for an unknown option, and for one that would have no effect: a part of the canonical URL beside `canonicalUrl`, or `queryParams` and
     * `allowedQueryParams` without `canonicalBaseUrl` or `canonicalPath`. Null counts as missing, and so does an empty array for a part.
     *
     * @param array<string, mixed> $options
     */
    public static function requireKnownOptions(array $options): void
    {
        OptionNames::requireKnown($options, self::OPTIONS);

        // Without these checks, the page would silently get another canonical URL than the caller expects.
        $parts = array_keys(array_intersect_key(array_filter($options, static fn(mixed $value): bool => $value !== null && $value !== []), ['canonicalBaseUrl' => 1, 'canonicalPath' => 1, 'queryParams' => 1, 'allowedQueryParams' => 1]));
        if ($parts !== [] && isset($options['canonicalUrl'])) {
            throw SeoInvalidArgumentException::invalidValue($parts[0], 'It has no effect beside canonicalUrl. Pass canonicalUrl alone, or canonicalBaseUrl and canonicalPath without it.');
        }
        if (in_array($parts, [['queryParams'], ['allowedQueryParams'], ['queryParams', 'allowedQueryParams'], ['allowedQueryParams', 'queryParams']], true)) {
            throw SeoInvalidArgumentException::invalidValue($parts[0], 'It has no effect without canonicalBaseUrl or canonicalPath.');
        }
    }

    /**
     * Checks the names of the options, and returns those that have a value. Null throws only for `robots`.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function options(array $options): array
    {
        self::requireKnownOptions($options);
        // The default allows indexing, so a lost rule must not become it.
        if (array_key_exists('robots', $options) && $options['robots'] === null) {
            throw SeoInvalidArgumentException::emptyField('robots');
        }

        return self::withoutNull($options);
    }

    /**
     * An application often passes a record that has null in the place of a missing value, so null means the same as no key.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function withoutNull(array $data): array
    {
        return array_filter($data, static fn(mixed $value): bool => $value !== null);
    }

    /**
     * Does the same as withoutNull(), also inside the nested records of $keys, such as an address. A record of which null leaves nothing, or only
     * its `@type`, has no value.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function withoutNullRecords(array $data, string ...$keys): array
    {
        foreach ($keys as $key) {
            $record = $data[$key] ?? null;
            // The schema builder refuses a record that is too deep or contains itself.
            if (is_array($record) && !array_is_list($record) && !JsonDepth::isTooDeep($record)) {
                $data[$key] = self::recordWithoutNull($record);
            }
        }

        return self::withoutNull($data);
    }

    private static function recordWithoutNull(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $record = array_filter(array_map(self::recordWithoutNull(...), $value), static fn(mixed $item): bool => $item !== null);
        if (count($record) < count($value) && array_diff_key($record, ['@type' => true]) === []) {
            return null;
        }

        return array_is_list($value) ? array_values($record) : $record;
    }

    /** Removes the gaps from the keys of a list, such as one of array_filter(). Another value stays as given. */
    public static function listValue(mixed $value): mixed
    {
        return is_array($value) ? ListKeys::reindex($value) : $value;
    }

    /**
     * The items and the options are both arrays, so one is easily passed in the place of the other.
     *
     * @param array<array-key, mixed> $items
     */
    public static function refuseOptionsAsItems(array $items): void
    {
        $keys = array_map(static fn(int|string $key): string => strtolower((string) $key), array_keys($items));
        $names = array_filter(self::OPTIONS, static fn(string $option): bool => in_array(strtolower($option), $keys, true));
        if ($names !== []) {
            throw SeoInvalidArgumentException::invalidValue('items', 'It holds the option [' . reset($names) . ']. Pass the items as the third argument and the options as the fourth.');
        }
    }

    /**
     * The same mistake with the data of an optional argument. The data can be a record of the application, so it throws
     * only without any option, and not for a name that such a record often has, such as `imageUrl`.
     *
     * @param array<string, mixed> $data
     * @param array<string, mixed> $options
     */
    public static function refuseOptionsAsData(array $data, array $options, string $field): void
    {
        $names = array_diff(array_intersect(self::OPTIONS, array_keys($data)), self::RECORD_NAMES);
        if (self::withoutNull($options) === [] && $names !== []) {
            throw SeoInvalidArgumentException::invalidValue($field, 'It holds the option [' . reset($names) . "]. The options are the argument after [{$field}].");
        }
    }

    /** @param array<string, mixed> $data */
    public static function requireString(array $data, string $key, string $field): string
    {
        if (!array_key_exists($key, $data)) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        return self::expectString($data[$key], $field);
    }

    /**
     * Returns the text as given. Null and a blank text throw as an empty field.
     *
     * @param string $accepted what the field accepts, for the message about a value of another type
     */
    public static function expectString(mixed $value, string $field, string $accepted = 'a string'): string
    {
        if ($value === null || (is_string($value) && BlankText::isBlank($value))) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        if (!is_string($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected {$accepted}, " . get_debug_type($value) . ' given.');
        }

        return $value;
    }

    /** Reads a page option. An option of whitespace only is left out of the page, so the caller must handle it. */
    public static function expectOption(mixed $value, string $field): string
    {
        return is_string($value) && $value !== '' ? $value : self::expectString($value, $field);
    }

    /**
     * Reads the width or height of the sharing image.
     *
     * @param array<string, mixed> $options
     */
    public static function imageSize(array $options, string $field): ?int
    {
        $pixels = $options[$field] ?? null;
        if ($pixels !== null && !is_int($pixels)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected an integer, ' . get_debug_type($pixels) . ' given.');
        }
        ImageSize::requirePositive($pixels, $field);

        return $pixels;
    }

    /**
     * Returns the Schema.org URL of an enum value, and names the preset field when the value is wrong.
     *
     * @param class-string<\BackedEnum> $enum
     */
    public static function expectSchemaOrgEnum(mixed $value, string $enum, string $field): string
    {
        if (!$value instanceof $enum) {
            $value = self::expectString($value, $field, 'a string or an ' . substr((string) strrchr($enum, '\\'), 1) . ' case');
        }

        return self::schemaOrgEnumValue($value, $enum, $field);
    }

    /** Returns the price as text. A float keeps at most six decimals. */
    public static function expectPrice(mixed $value, string $field): string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected string, integer, or float price.');
        }
        if ($value === '') {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        $price = SchemaLiteral::priceText($value, $field);
        if (!SchemaLiteral::isPrice($price)) {
            throw SeoInvalidArgumentException::invalidValue($field, "[{$price}] is not a price such as 19.99: digits with a dot, and no currency or thousands separator.");
        }

        return $price;
    }

    public static function expectCurrency(mixed $value, string $field): string
    {
        $currency = self::expectString($value, $field);
        if (!SchemaLiteral::isCurrencyCode($currency)) {
            throw SeoInvalidArgumentException::invalidValue($field, "[{$currency}] is not a three-letter ISO 4217 code such as USD.");
        }

        return $currency;
    }

    public static function expectDate(mixed $value, string $field): string
    {
        $date = self::expectString($value, $field);
        if (!SchemaLiteral::isDate($date)) {
            throw SeoInvalidArgumentException::invalidValue($field, "[{$date}] is not an ISO 8601 date such as 2026-01-31 or 2026-01-31T09:00:00+02:00.");
        }

        return $date;
    }

    /**
     * Reads the discount of a product: its price, and its start and end when the product has them. A price of 0 means no discount.
     *
     * @param array<string, mixed> $product
     * @return array{price: string, start: ?string, end: ?string}|null
     */
    public static function sale(array $product): ?array
    {
        if (!isset($product['salePrice'])) {
            return null;
        }

        $sale = self::expectPrice($product['salePrice'], 'product.salePrice');
        // Shops store 0 for a product without a discount, and Google refuses a price of 0.
        if (SchemaLiteral::comparePrices($sale, '0') === 0) {
            return null;
        }
        if (!isset($product['price'], $product['currency'])) {
            throw SeoInvalidArgumentException::invalidValue('product.salePrice', 'It needs product.price, the price without the discount, and product.currency.');
        }
        if (SchemaLiteral::comparePrices($sale, self::expectPrice($product['price'], 'product.price')) >= 0) {
            throw SeoInvalidArgumentException::invalidValue('product.salePrice', 'It must be lower than product.price, the price without the discount.');
        }

        $start = isset($product['salePriceStart']) ? self::expectDateTime($product['salePriceStart'], 'product.salePriceStart') : null;
        $end = isset($product['salePriceEnd']) ? self::expectDateTime($product['salePriceEnd'], 'product.salePriceEnd') : null;
        if ($start !== null && $end !== null && new \DateTimeImmutable($end) <= new \DateTimeImmutable($start)) {
            throw SeoInvalidArgumentException::invalidValue('product.salePriceEnd', 'It must be later than product.salePriceStart.');
        }

        return ['price' => $sale, 'start' => $start, 'end' => $end];
    }

    /** Reads a date with a time and an offset, because both Google and Facebook need the exact moment. */
    private static function expectDateTime(mixed $value, string $field): string
    {
        $date = self::expectDate($value, $field);
        if (preg_match('/\A\d{4}-\d{2}-\d{2}T(?:[01]\d|2[0-3]):\d{2}(?::[0-5]\d)?(?:Z|[+-]\d{2}:\d{2})\z/', $date) !== 1) {
            throw SeoInvalidArgumentException::invalidValue($field, "[{$date}] is not a date with a time and an offset such as 2026-01-31T09:00+02:00.");
        }

        return $date;
    }

    /** Sharing sites and search engines read an image only from its full URL. */
    public static function expectImageUrl(mixed $value, string $field): string
    {
        $url = BlankText::trimUrl(self::expectString($value, $field));
        if (!HttpUrlValidator::isValid($url)) {
            throw SeoInvalidArgumentException::invalidValue($field, "[{$url}] is not an absolute HTTP or HTTPS URL.");
        }

        return $url;
    }

    /** The link of a breadcrumb or list item. Search engines read these links outside the page, so they need the full URL. */
    public static function expectPageUrl(mixed $value, string $field, string $accepted = 'a string'): string
    {
        $url = BlankText::trimUrl(self::expectString($value, $field, $accepted));
        if (!HttpUrlValidator::isValid($url)) {
            throw SeoInvalidArgumentException::invalidValue($field, "[{$url}] is not an absolute HTTP or HTTPS URL.");
        }

        return $url;
    }

    /**
     * Returns null when the options give no URL or a blank one, so that a schema leaves out its `url`.
     *
     * @param array<string, mixed> $options
     */
    public static function canonicalFromOptions(array $options): ?string
    {
        $canonical = self::canonicalOption($options);

        return $canonical === '' ? null : $canonical;
    }

    /** @param array<string, mixed> $options */
    private static function canonicalOption(array $options): ?string
    {
        $options = self::options($options);

        if (array_key_exists('canonicalUrl', $options)) {
            return BlankText::trimUrl(self::expectOption($options['canonicalUrl'], 'canonicalUrl'));
        }

        if (!array_key_exists('canonicalBaseUrl', $options) && !array_key_exists('canonicalPath', $options)) {
            return null;
        }

        $baseUrl = array_key_exists('canonicalBaseUrl', $options)
            ? self::expectOption($options['canonicalBaseUrl'], 'canonicalBaseUrl')
            : null;

        $builder = new CanonicalUrlBuilder($baseUrl);

        if (array_key_exists('canonicalPath', $options)) {
            $builder->setPath(self::expectOption($options['canonicalPath'], 'canonicalPath'));
        }

        if (array_key_exists('queryParams', $options)) {
            $builder->setQueryParams(self::queryParams($options['queryParams']));
        }

        if (array_key_exists('allowedQueryParams', $options)) {
            $builder->preserveQueryParams(self::stringList($options['allowedQueryParams'], 'allowedQueryParams'));
        }

        return BlankText::trimUrl($builder->build());
    }

    /**
     * @param array<string, mixed> $options
     * @param JsonLdSchemaDTO|array<string, mixed> $schema
     * @return array<string, mixed>
     */
    public static function appendExtraSchema(array $options, JsonLdSchemaDTO|array $schema): array
    {
        $extraSchemas = self::listValue($options['extraSchemas'] ?? []);
        if (!is_array($extraSchemas) || !array_is_list($extraSchemas)) {
            throw SeoInvalidArgumentException::invalidSchemaEntry('extraSchemas');
        }

        $extraSchemas[] = $schema;
        $options['extraSchemas'] = $extraSchemas;

        return $options;
    }

    /**
     * Returns an array that has only filled strings as keys. Null, an empty string, and an empty array throw as an empty field, and a list throws
     * too.
     *
     * @param string $accepted what the field accepts, for the message about a value of another type
     * @return array<string, mixed>
     */
    public static function associativeArray(mixed $value, string $field, string $accepted = 'an associative array'): array
    {
        if ($value === null || $value === '' || $value === []) {
            throw SeoInvalidArgumentException::emptyField($field);
        }

        if (!is_array($value) || array_is_list($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, "Expected {$accepted}, " . (is_array($value) ? 'list' : get_debug_type($value)) . ' given.');
        }

        $normalized = [];
        foreach ($value as $key => $item) {
            if (!is_string($key) || $key === '') {
                throw SeoInvalidArgumentException::invalidValue($field, 'Expected associative array with non-empty string keys.');
            }

            $normalized[$key] = $item;
        }

        return $normalized;
    }

    /**
     * @return array<string, string|int|float|bool|null>
     */
    private static function queryParams(mixed $value): array
    {
        if (!is_array($value)) {
            throw SeoInvalidArgumentException::invalidValue('queryParams', 'Expected associative query parameter array.');
        }

        if ($value === []) {
            return [];
        }

        if (array_is_list($value)) {
            throw SeoInvalidArgumentException::invalidValue('queryParams', 'Expected associative query parameter array.');
        }

        $normalized = [];
        foreach ($value as $key => $item) {
            if (!is_string($key) || $key === '') {
                throw SeoInvalidArgumentException::invalidValue('queryParams', 'Expected non-empty string query parameter names.');
            }

            if (!is_string($item) && !is_int($item) && !is_float($item) && !is_bool($item) && $item !== null) {
                throw SeoInvalidArgumentException::invalidValue('queryParams', 'Expected scalar string, integer, float, boolean, or null values.');
            }

            $normalized[$key] = $item;
        }

        return $normalized;
    }

    /** @return list<string> */
    private static function stringList(mixed $value, string $field): array
    {
        $value = self::listValue($value);
        if (!is_array($value) || !array_is_list($value)) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Expected a list of strings.');
        }

        $normalized = [];
        foreach ($value as $item) {
            if (!is_string($item) || $item === '') {
                throw SeoInvalidArgumentException::invalidValue($field, 'Expected a list of non-empty strings.');
            }

            $normalized[] = $item;
        }

        return $normalized;
    }
}
