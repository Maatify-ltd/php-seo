<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A simple WebSite schema with an optional site search. Use WebSiteJsonLdBuilder for more properties. */
final readonly class WebsiteSchemaDTO implements \JsonSerializable
{
    /**
     * Null leaves the site search out.
     *
     * @param string $url an absolute HTTP or HTTPS URL
     * @param string|null $searchUrlTemplate the search URL with the placeholder `{search_term_string}`, such as `https://example.com/search?q={search_term_string}`. The placeholder is not checked.
     * @throws SeoInvalidArgumentException When a text is blank or a URL is not valid.
     */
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
        if (!HttpUrlValidator::isValid(BlankText::trimUrl($this->url))) {
            throw SeoInvalidArgumentException::invalidUrl($this->url, field: 'url');
        }
        if ($this->searchUrlTemplate !== null && BlankText::isBlank($this->searchUrlTemplate)) {
            throw SeoInvalidArgumentException::emptyField('searchUrlTemplate');
        }
        if ($this->searchUrlTemplate !== null && !HttpUrlValidator::isValid(BlankText::trimUrl($this->searchUrlTemplate))) {
            throw SeoInvalidArgumentException::invalidUrl($this->searchUrlTemplate, field: 'searchUrlTemplate');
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
            'url' => BlankText::trimUrl($this->url),
        ];

        if ($this->searchUrlTemplate !== null) {
            $schema['potentialAction'] = [
                '@type' => 'SearchAction',
                'target' => BlankText::trimUrl($this->searchUrlTemplate),
                'query-input' => 'required name=search_term_string',
            ];
        }

        return $schema;
    }
}
