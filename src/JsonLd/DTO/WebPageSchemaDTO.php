<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A simple WebPage schema. Use WebPageJsonLdBuilder for more properties. */
final readonly class WebPageSchemaDTO implements \JsonSerializable
{
    /**
     * Null leaves the description out.
     *
     * @param string $url an absolute HTTP or HTTPS URL
     * @throws SeoInvalidArgumentException When a text is blank or the URL is not valid.
     */
    public function __construct(
        public string $name,
        public string $url,
        public ?string $description = null,
    ) {
        if (BlankText::isBlank($this->name)) {
            throw SeoInvalidArgumentException::emptyField('name');
        }
        if (BlankText::isBlank($this->url)) {
            throw SeoInvalidArgumentException::emptyField('url');
        }
        if (!HttpUrlValidator::isValid(BlankText::trimUrl($this->url))) {
            throw SeoInvalidArgumentException::invalidUrl($this->url, field: 'url');
        }
        if ($this->description !== null && BlankText::isBlank($this->description)) {
            throw SeoInvalidArgumentException::emptyField('description');
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => trim($this->name),
            'url' => BlankText::trimUrl($this->url),
        ];

        if ($this->description !== null) {
            $schema['description'] = trim($this->description);
        }

        return $schema;
    }
}
