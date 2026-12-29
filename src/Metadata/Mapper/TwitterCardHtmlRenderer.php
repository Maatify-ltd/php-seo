<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\Mapper;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;

/** Renders the Twitter Card tags of a MetaTagsDTO. A blank value gives no tag. */
final readonly class TwitterCardHtmlRenderer
{
    /** Returns the tags with escaped values, one on each line, or an empty string when there are none. */
    public function render(MetaTagsDTO $metaTags): string
    {
        $tags = [];
        $this->appendName($tags, 'twitter:card', $metaTags->twitterCard);
        $this->appendName($tags, 'twitter:site', $metaTags->twitterSite);
        $this->appendName($tags, 'twitter:creator', $metaTags->twitterCreator);
        $this->appendName($tags, 'twitter:title', $metaTags->twitterTitle);
        $this->appendName($tags, 'twitter:description', $metaTags->twitterDescription);
        $this->appendName($tags, 'twitter:image', $metaTags->twitterImage);
        $this->appendName($tags, 'twitter:image:alt', $metaTags->twitterImageAlt);

        return implode("\n", $tags);
    }

    /** @param list<string> $tags */
    private function appendName(array &$tags, string $name, ?string $value): void
    {
        if ($value === null || BlankText::isBlank($value)) {
            return;
        }

        $tags[] = '<meta name="' . $this->escapeAttribute($name) . '" content="' . $this->escapeAttribute($value) . '">';
    }

    private function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
