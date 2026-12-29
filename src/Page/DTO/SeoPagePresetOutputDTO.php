<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;

/** The result of a page preset: its metadata, social tags, and schemas, and the rendered head HTML. */
final readonly class SeoPagePresetOutputDTO implements \JsonSerializable
{
    /**
     * @param list<array{name: string, content: string, attribute: string}> $socialTags
     * @param list<JsonLdSchemaDTO> $schemas
     * @param list<HreflangLinkDTO> $hreflangLinks
     * @throws SeoInvalidArgumentException when a tag, a schema, or an hreflang link has another type
     */
    public function __construct(
        public MetaTagsDTO $metaTags,
        public ?string $canonicalUrl,
        public string $robots,
        public array $socialTags = [],
        public string $socialHtml = '',
        public array $schemas = [],
        public string $html = '',
        public array $hreflangLinks = [],
    ) {
        ListItems::requireTags($socialTags, ['name', 'content', 'attribute'], 'socialTags');
        ListItems::requireInstances($schemas, JsonLdSchemaDTO::class, 'schemas');
        ListItems::requireInstances($hreflangLinks, HreflangLinkDTO::class, 'hreflangLinks');
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->jsonSerialize();
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'meta_tags' => $this->metaTags->jsonSerialize(),
            'canonical_url' => $this->canonicalUrl,
            'robots' => $this->robots,
            'social_tags' => $this->socialTags,
            'social_html' => $this->socialHtml,
            'schemas' => array_map(
                static fn(JsonLdSchemaDTO $schema): array => $schema->jsonSerialize(),
                $this->schemas,
            ),
            'html' => $this->html,
            'hreflang_links' => array_map(static fn(HreflangLinkDTO $link): array => $link->toArray(), $this->hreflangLinks),
        ];
    }
}
