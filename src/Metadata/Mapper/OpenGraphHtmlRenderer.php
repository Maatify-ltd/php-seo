<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\Mapper;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;

/** Renders the Open Graph tags of a MetaTagsDTO. A blank value gives no tag. */
final readonly class OpenGraphHtmlRenderer
{
    /** Returns the tags with escaped values, one on each line, or an empty string when there are none. */
    public function render(MetaTagsDTO $metaTags): string
    {
        $tags = [];
        $this->appendProperty($tags, 'og:title', $metaTags->openGraphTitle);
        $this->appendProperty($tags, 'og:description', $metaTags->openGraphDescription);
        $this->appendProperty($tags, 'og:type', $metaTags->openGraphType);
        $this->appendProperty($tags, 'og:url', $metaTags->openGraphUrl);
        $this->appendProperty($tags, 'og:site_name', $metaTags->openGraphSiteName);
        $this->appendProperty($tags, 'og:locale', $metaTags->openGraphLocale);
        $this->appendProperty($tags, 'og:image', $metaTags->openGraphImage);
        $this->appendProperty($tags, 'og:image:width', $metaTags->openGraphImageWidth === null ? null : (string) $metaTags->openGraphImageWidth);
        $this->appendProperty($tags, 'og:image:height', $metaTags->openGraphImageHeight === null ? null : (string) $metaTags->openGraphImageHeight);
        $this->appendProperty($tags, 'og:image:alt', $metaTags->openGraphImageAlt);
        foreach ($metaTags->openGraphTags as $tag) {
            $this->appendProperty($tags, $tag['name'], $tag['content']);
        }

        return implode("\n", $tags);
    }

    /** @param list<string> $tags */
    private function appendProperty(array &$tags, string $property, ?string $value): void
    {
        if ($value === null || BlankText::isBlank($value)) {
            return;
        }

        $tags[] = '<meta property="' . $this->escapeAttribute($property) . '" content="' . $this->escapeAttribute($value) . '">';
    }

    private function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
