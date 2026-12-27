<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A simple WebSite schema with an optional site search. Use WebSiteJsonLdBuilder for more properties. */
final readonly class WebsiteSchemaDTO implements \JsonSerializable
{
    public function __construct(
        public string $name,
        public string $url,
        public ?string $searchUrlTemplate = null,
    ) {
        if (BlankText::isBlank($this->name)) {
            throw SeoInvalidArgumentException::emptyField('name');
        }
        if (BlankText::isBlank($this->url)) {
            throw SeoInvalidArgumentException::emptyField('url');
        }
        if ($this->searchUrlTemplate !== null && BlankText::isBlank($this->searchUrlTemplate)) {
            throw SeoInvalidArgumentException::emptyField('searchUrlTemplate');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => trim($this->name),
            'url' => trim($this->url),
        ];

        if ($this->searchUrlTemplate !== null) {
            $schema['potentialAction'] = [
                '@type' => 'SearchAction',
                'target' => trim($this->searchUrlTemplate),
                'query-input' => 'required name=search_term_string',
            ];
        }

        return $schema;
    }
}
