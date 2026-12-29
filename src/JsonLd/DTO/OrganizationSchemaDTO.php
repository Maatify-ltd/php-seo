<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A simple Organization schema. Use OrganizationJsonLdBuilder for more properties. */
final readonly class OrganizationSchemaDTO implements \JsonSerializable
{
    /** @var list<string> */
    public array $sameAsUrls;

    /**
     * The URLs must be absolute HTTP or HTTPS URLs. Null leaves a property out.
     *
     * @param array<int, string> $sameAsUrls profile pages of the same organization
     * @throws SeoInvalidArgumentException When a text is blank, a URL is not valid, or an item of `$sameAsUrls` is not a text.
     */
    public function __construct(
        public string $name,
        public ?string $url = null,
        public ?string $logoUrl = null,
        array $sameAsUrls = [],
    ) {
        ListItems::requireStrings($sameAsUrls, 'sameAsUrls');
        $this->sameAsUrls = array_values($sameAsUrls);

        if (BlankText::isBlank($this->name)) {
            throw SeoInvalidArgumentException::emptyField('name');
        }
        $this->assertOptionalUrl($this->url, 'url');
        $this->assertOptionalUrl($this->logoUrl, 'logoUrl');

        foreach ($this->sameAsUrls as $sameAsUrl) {
            if (BlankText::isBlank($sameAsUrl)) {
                throw SeoInvalidArgumentException::emptyField('sameAsUrls');
            }
            if (!HttpUrlValidator::isValid(BlankText::trimUrl($sameAsUrl))) {
                throw SeoInvalidArgumentException::invalidUrl($sameAsUrl, field: 'sameAsUrls');
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => trim($this->name),
        ];

        if ($this->url !== null) {
            $schema['url'] = BlankText::trimUrl($this->url);
        }
        if ($this->logoUrl !== null) {
            $schema['logo'] = BlankText::trimUrl($this->logoUrl);
        }
        if ($this->sameAsUrls !== []) {
            $schema['sameAs'] = array_map(BlankText::trimUrl(...), $this->sameAsUrls);
        }

        return $schema;
    }

    private function assertOptionalUrl(?string $url, string $field): void
    {
        if ($url !== null && BlankText::isBlank($url)) {
            throw SeoInvalidArgumentException::emptyField($field);
        }
        if ($url !== null && !HttpUrlValidator::isValid(BlankText::trimUrl($url))) {
            throw SeoInvalidArgumentException::invalidUrl($url, field: $field);
        }
    }
}
