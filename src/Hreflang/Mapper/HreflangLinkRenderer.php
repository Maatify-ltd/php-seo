<?php

declare(strict_types=1);

namespace Maatify\Seo\Hreflang\Mapper;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;

/** Renders hreflang links as `<link rel="alternate">` tags. */
final readonly class HreflangLinkRenderer
{
    /**
     * Returns one escaped tag on each line, or an empty string for an empty list.
     *
     * @param HreflangLinkDTO|array<int, HreflangLinkDTO>|array{hreflang: string, url: string} $links one link, or a list of HreflangLinkDTO; a list
     *   of arrays is refused
     * @throws SeoInvalidArgumentException when an entry has another type, or the values of a single array are not valid
     */
    public function render(HreflangLinkDTO|array $links): string
    {
        $normalizedLinks = $this->normalizeLinks($links);
        $tags = [];

        foreach ($normalizedLinks as $link) {
            $tags[] = '<link rel="alternate" hreflang="'
                . $this->escapeAttribute($link->hreflang)
                . '" href="'
                . $this->escapeAttribute($link->url)
                . '">';
        }

        return implode("\n", $tags);
    }

    /**
     * @param HreflangLinkDTO|array<int, HreflangLinkDTO>|array{hreflang: string, url: string} $links
     * @return list<HreflangLinkDTO>
     */
    private function normalizeLinks(HreflangLinkDTO|array $links): array
    {
        if ($links instanceof HreflangLinkDTO) {
            return [$links];
        }

        if (isset($links['hreflang'], $links['url'])) {
            if (!is_string($links['hreflang']) || !is_string($links['url'])) {
                throw SeoInvalidArgumentException::invalidValue('links', 'The hreflang and the url must be texts.');
            }

            return [new HreflangLinkDTO($links['hreflang'], $links['url'])];
        }

        $normalized = [];
        foreach ($links as $index => $link) {
            if (!$link instanceof HreflangLinkDTO) {
                throw SeoInvalidArgumentException::invalidValue('links.' . (string) $index, 'Expected HreflangLinkDTO.');
            }

            $normalized[] = $link;
        }

        return $normalized;
    }

    private function escapeAttribute(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
