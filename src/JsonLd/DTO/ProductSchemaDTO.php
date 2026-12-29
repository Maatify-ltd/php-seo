<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A simple Product schema. Use ProductJsonLdBuilder for offers, ratings, and more properties. */
final readonly class ProductSchemaDTO implements \JsonSerializable
{
    /**
     * Null leaves a property out. An additional property replaces `name`, `@type`, or `@context`, but not a description, SKU, or brand that is given here.
     *
     * @param array<string, mixed> $additionalProperties
     * @throws SeoInvalidArgumentException When a text, a key, or an additional value is blank, or an additional value is null. Nested values are not checked.
     */
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?string $sku = null,
        public ?string $brandName = null,
        public array $additionalProperties = [],
    ) {
        if (BlankText::isBlank($this->name)) {
            throw SeoInvalidArgumentException::emptyField('name');
        }
        $this->assertOptionalString($this->description, 'description');
        $this->assertOptionalString($this->sku, 'sku');
        $this->assertOptionalString($this->brandName, 'brandName');

        foreach ($this->additionalProperties as $key => $value) {
            if (BlankText::isBlank((string) $key)) {
                throw SeoInvalidArgumentException::emptyField('additionalProperties.key');
            }
            if ($value === null || (is_string($value) && BlankText::isBlank($value))) {
                throw SeoInvalidArgumentException::emptyField('additionalProperties.' . $key);
            }
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $schema = array_merge(
            [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => trim($this->name),
            ],
            array_map(static fn(mixed $value): mixed => is_array($value) ? ListKeys::reindex($value) : $value, $this->additionalProperties),
        );

        if ($this->description !== null) {
            $schema['description'] = trim($this->description);
        }
        if ($this->sku !== null) {
            $schema['sku'] = trim($this->sku);
        }
        if ($this->brandName !== null) {
            $schema['brand'] = [
                '@type' => 'Brand',
                'name' => trim($this->brandName),
            ];
        }

        return $schema;
    }

    private function assertOptionalString(?string $value, string $field): void
    {
        if ($value !== null && BlankText::isBlank($value)) {
            throw SeoInvalidArgumentException::emptyField($field);
        }
    }
}
