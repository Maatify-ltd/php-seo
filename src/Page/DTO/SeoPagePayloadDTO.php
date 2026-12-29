<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\DTO;

use Maatify\Seo\Common\Service\ListKeys;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Builder\HreflangLinkBuilder;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Redirect\DTO\RedirectDecisionDTO;

/** The metadata, schemas, and hreflang links of one page, with an optional redirect decision and sitemap XML. */
final readonly class SeoPagePayloadDTO implements \JsonSerializable
{
    /** @var list<HreflangLinkDTO> */
    public array $hreflangLinks;

    /**
     * @param array<mixed> $schemas only JsonLdSchemaDTO objects
     * @param array<int|string, HreflangLinkDTO|array{hreflang?: mixed, url?: mixed}|string> $hreflangLinks the language versions of the page, such
     *   as `['ar' => 'https://…']`
     * @throws SeoInvalidArgumentException when a schema has another type, $sitemapXml is blank, or a hreflang link is wrong
     */
    public function __construct(
        public MetaTagsDTO $metaTags,
        public array $schemas = [],
        public ?RedirectDecisionDTO $redirectDecision = null,
        public ?string $sitemapXml = null,
        array $hreflangLinks = [],
    ) {
        $this->hreflangLinks = (new HreflangLinkBuilder())->addMany($hreflangLinks)->all();

        foreach ($this->schemas as $key => $schema) {
            if (!$schema instanceof JsonLdSchemaDTO) {
                throw SeoInvalidArgumentException::invalidSchemaEntry('schemas[' . $key . ']', 'a JsonLdSchemaDTO');
            }
        }
        if ($this->sitemapXml !== null && trim($this->sitemapXml) === '') {
            throw SeoInvalidArgumentException::emptyField('sitemapXml');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'meta_tags' => $this->metaTags->jsonSerialize(),
            'schemas' => array_map(
                static function (mixed $schema): array { /** @var JsonLdSchemaDTO $schema */ return $schema->jsonSerialize();
                },
                ListKeys::reindex($this->schemas),
            ),
            'redirect_decision' => $this->redirectDecision?->jsonSerialize(),
            'sitemap_xml' => $this->sitemapXml,
            'hreflang_links' => array_map(static fn(HreflangLinkDTO $link): array => $link->toArray(), $this->hreflangLinks),
        ];
    }
}
