<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Mapper;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\Hreflang\Mapper\HreflangLinkRenderer;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Metadata\Mapper\MetaTagsHtmlRenderer;
use Maatify\Seo\Metadata\Mapper\OpenGraphHtmlRenderer;
use Maatify\Seo\Metadata\Mapper\TwitterCardHtmlRenderer;
use Maatify\Seo\Page\DTO\SeoHeadHtmlDTO;
use Maatify\Seo\Page\DTO\SeoPagePayloadDTO;

/** Renders a MetaTagsDTO and the JSON-LD of a page, as one string or as separate sections. Hreflang links belong to the meta section. */
final readonly class SeoHeadHtmlRenderer
{
    public function __construct(
        private MetaTagsHtmlRenderer $metaTagsHtmlRenderer = new MetaTagsHtmlRenderer(),
        private OpenGraphHtmlRenderer $openGraphHtmlRenderer = new OpenGraphHtmlRenderer(),
        private TwitterCardHtmlRenderer $twitterCardHtmlRenderer = new TwitterCardHtmlRenderer(),
        private JsonLdScriptRenderer $jsonLdScriptRenderer = new JsonLdScriptRenderer(),
        private HreflangLinkRenderer $hreflangLinkRenderer = new HreflangLinkRenderer(),
    ) {}

    /**
     * Returns the whole head as one string.
     *
     * @param array<mixed> $schemas builders, schema DTOs, or schema arrays
     * @param list<HreflangLinkDTO> $hreflangLinks
     * @throws SeoInvalidArgumentException when an entry of $schemas is not a schema, or one of $hreflangLinks is not a HreflangLinkDTO
     * @throws JsonLdBuildException when a schema holds a value that JSON cannot represent
     */
    public function render(MetaTagsDTO $metaTags, array $schemas = [], array $hreflangLinks = []): string
    {
        return $this->renderDto($metaTags, $schemas, $hreflangLinks)->fullHtml;
    }

    /**
     * Returns each section of the head on its own, and all of them together in `fullHtml`.
     *
     * @param array<mixed> $schemas builders, schema DTOs, or schema arrays
     * @param list<HreflangLinkDTO> $hreflangLinks
     * @throws SeoInvalidArgumentException when an entry of $schemas is not a schema, or one of $hreflangLinks is not a HreflangLinkDTO
     * @throws JsonLdBuildException when a schema holds a value that JSON cannot represent
     */
    public function renderDto(MetaTagsDTO $metaTags, array $schemas = [], array $hreflangLinks = []): SeoHeadHtmlDTO
    {
        $metaHtml = $this->joinSections([$this->metaTagsHtmlRenderer->render($metaTags), $this->hreflangLinkRenderer->render($hreflangLinks)]);
        $openGraphHtml = $this->openGraphHtmlRenderer->render($metaTags);
        $twitterCardHtml = $this->twitterCardHtmlRenderer->render($metaTags);
        $jsonLdHtml = $this->jsonLdScriptRenderer->render($schemas);

        return new SeoHeadHtmlDTO(
            metaHtml: $metaHtml,
            openGraphHtml: $openGraphHtml,
            twitterCardHtml: $twitterCardHtml,
            jsonLdHtml: $jsonLdHtml,
            fullHtml: $this->joinSections([
                $metaHtml,
                $openGraphHtml,
                $twitterCardHtml,
                $jsonLdHtml,
            ]),
        );
    }

    /**
     * Renders a payload of SeoPageRenderService or FluentSeoBuilder as one string.
     * Its redirect decision and sitemap XML are not part of the head, so they are left out.
     *
     * @throws JsonLdBuildException when a schema holds a value that JSON cannot represent
     */
    public function renderPayload(SeoPagePayloadDTO $payload): string
    {
        return $this->render($payload->metaTags, array_values($payload->schemas), $payload->hreflangLinks);
    }

    /**
     * Renders a payload of SeoPageRenderService or FluentSeoBuilder as separate sections.
     * Its redirect decision and sitemap XML are not part of the head, so they are left out.
     *
     * @throws JsonLdBuildException when a schema holds a value that JSON cannot represent
     */
    public function renderPayloadDto(SeoPagePayloadDTO $payload): SeoHeadHtmlDTO
    {
        return $this->renderDto($payload->metaTags, array_values($payload->schemas), $payload->hreflangLinks);
    }

    /** @param list<string> $sections */
    private function joinSections(array $sections): string
    {
        return implode("\n", array_values(array_filter($sections, static fn(string $section): bool => $section !== '')));
    }
}
