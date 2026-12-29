<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A page of an hreflang group, with the links that it contains. */
final readonly class HreflangValidationPageDTO implements \JsonSerializable
{
    /**
     * @param list<HreflangValidationLinkDTO> $links
     * @throws SeoInvalidArgumentException When the page URL is empty, or $links is not a list of HreflangValidationLinkDTO.
     */
    public function __construct(
        public string $pageUrl,
        public array $links,
    ) {
        if ($this->pageUrl === '') {
            throw SeoInvalidArgumentException::emptyField('pageUrl');
        }

        self::assertLinks($this->links);
    }

    private static function assertLinks(mixed $links): void
    {
        if (!is_array($links) || !array_is_list($links)) {
            throw SeoInvalidArgumentException::invalidValue('links', 'Expected a list of HreflangValidationLinkDTO objects.');
        }

        foreach ($links as $index => $link) {
            if (!$link instanceof HreflangValidationLinkDTO) {
                throw SeoInvalidArgumentException::invalidValue("links.{$index}", 'Expected a HreflangValidationLinkDTO.');
            }
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'page_url' => $this->pageUrl,
            'links' => $this->links,
        ];
    }
}
