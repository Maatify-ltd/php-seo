<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Mapper;

use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\Hreflang\Mapper\HreflangLinkRenderer;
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
     * @param array<mixed> $schemas
     * @param list<HreflangLinkDTO> $hreflangLinks
     */
    public function render(MetaTagsDTO $metaTags, array $schemas = [], array $hreflangLinks = []): string
    {
        return $this->renderDto($metaTags, $schemas, $hreflangLinks)->fullHtml;
    }

    /**
     * Returns each section of the head on its own, and all of them together in `fullHtml`.
     *
     * @param array<mixed> $schemas
     * @param list<HreflangLinkDTO> $hreflangLinks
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

    /** Renders the result of SeoPageRenderService as one string. */
    public function renderPayload(SeoPagePayloadDTO $payload): string
    {
        return $this->render($payload->metaTags, array_values($payload->schemas), $payload->hreflangLinks);
    }

    /** Renders the result of SeoPageRenderService as separate sections. */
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
