<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The pages of one hreflang group, for GoogleHreflangClusterValidator. */
final readonly class HreflangValidationClusterDTO implements \JsonSerializable
{
    /**
     * @param list<HreflangValidationPageDTO> $pages each page once. The links of the first page are compared with those of the others.
     * @throws SeoInvalidArgumentException When $pages is not a list of HreflangValidationPageDTO, or two pages have the same URL.
     */
    public function __construct(
        public array $pages,
    ) {
        self::assertPages($this->pages);
    }

    private static function assertPages(mixed $pages): void
    {
        if (!is_array($pages) || !array_is_list($pages)) {
            throw SeoInvalidArgumentException::invalidValue('pages', 'Expected a list of HreflangValidationPageDTO objects.');
        }

        $seenPageUrls = [];
        foreach ($pages as $index => $page) {
            if (!$page instanceof HreflangValidationPageDTO) {
                throw SeoInvalidArgumentException::invalidValue("pages.{$index}", 'Expected a HreflangValidationPageDTO.');
            }

            $identity = strlen($page->pageUrl) . ':' . $page->pageUrl;
            if (isset($seenPageUrls[$identity])) {
                throw SeoInvalidArgumentException::invalidValue("pages.{$index}.pageUrl", 'Page identities must be unique within the cluster.');
            }

            $seenPageUrls[$identity] = true;
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'pages' => $this->pages,
        ];
    }
}
