<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A schema of any type from its type name and properties. Blank and null values are rejected. */
final readonly class GenericSchemaDTO implements \JsonSerializable
{
    /**
     * Properties named `@context` or `@type` replace the ones that the DTO writes.
     *
     * @param array<string, mixed> $properties
     * @throws SeoInvalidArgumentException When the type, a key, or a value at any level is blank, null, or an empty array.
     */
    public function __construct(
        public string $type,
        public array $properties = [],
    ) {
        if (BlankText::isBlank($this->type)) {
            throw SeoInvalidArgumentException::emptyField('type');
        }

        $this->assertValidProperties($this->properties, 'properties');
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return array_merge(
            [
                '@context' => 'https://schema.org',
                '@type' => trim($this->type),
            ],
            array_map(static fn(mixed $value): mixed => is_array($value) ? ListKeys::reindex($value) : $value, $this->properties),
        );
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function assertValidProperties(array $properties, string $field): void
    {
        foreach ($properties as $key => $value) {
            if (BlankText::isBlank((string) $key)) {
                throw SeoInvalidArgumentException::emptyField($field . '.key');
            }

            if ($value === null) {
                throw SeoInvalidArgumentException::emptyField($field . '.' . $key);
            }

            if (is_string($value) && BlankText::isBlank($value)) {
                throw SeoInvalidArgumentException::emptyField($field . '.' . $key);
            }

            if (is_array($value)) {
                if ($value === []) {
                    throw SeoInvalidArgumentException::emptyField($field . '.' . $key);
                }

                /** @var array<string, mixed> $nested */
                $nested = $value;
                $this->assertValidProperties($nested, $field . '.' . $key);
            }
        }
    }
}
