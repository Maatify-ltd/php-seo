<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\Mapper;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;

/**
 * Renders the title, description, canonical, robots, favicon, and site verification tags, and the robots tags of single crawlers.
 * A blank value gives no tag.
 */
final readonly class MetaTagsHtmlRenderer
{
    /** Returns the tags with escaped values, one on each line, or an empty string when there are none. */
    public function render(MetaTagsDTO $metaTags): string
    {
        $tags = [];
        $this->appendTag($tags, '<title>' . $this->escapeText($metaTags->title) . '</title>', $metaTags->title);
        $this->appendTag($tags, '<meta name="description" content="' . $this->escapeAttribute((string) $metaTags->description) . '">', $metaTags->description);
        $this->appendTag($tags, '<link rel="canonical" href="' . $this->escapeAttribute((string) $metaTags->canonicalUrl) . '">', $metaTags->canonicalUrl);
        $this->appendTag($tags, '<meta name="robots" content="' . $this->escapeAttribute($metaTags->robots) . '">', $metaTags->robots);
        foreach ($metaTags->crawlerRobots as $tag) {
            $this->appendTag($tags, '<meta name="' . $this->escapeAttribute($tag['name']) . '" content="' . $this->escapeAttribute($tag['content']) . '">', $tag['content']);
        }
        $this->appendTag($tags, '<link rel="icon" href="' . $this->escapeAttribute((string) $metaTags->faviconUrl) . '">', $metaTags->faviconUrl);
        foreach ($metaTags->siteVerifications as $tag) {
            $this->appendTag($tags, '<meta name="' . $this->escapeAttribute($tag['name']) . '" content="' . $this->escapeAttribute($tag['content']) . '">', $tag['content']);
        }

        return implode("\n", $tags);
    }

    /** @param list<string> $tags */
    private function appendTag(array &$tags, string $tag, ?string $value): void
    {
        if ($value !== null && !BlankText::isBlank($value)) {
            $tags[] = $tag;
        }
    }

    private function escapeText(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    private function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
