<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The robots meta directives of a page, for GoogleRobotsMetaValidator. */
final readonly class RobotsMetaValidationInputDTO implements \JsonSerializable
{
    /**
     * @param list<string> $directives one rule in each entry, such as `noindex` or `max-snippet:50`, not a list with commas
     * @param ?string $canonicalUrl the canonical URL that the page declares. Without it or $pageUrl, the two are not compared.
     * @param ?string $pageUrl the URL of the page itself
     * @throws SeoInvalidArgumentException When $directives is not a list of strings.
     */
    public function __construct(
        public array $directives,
        public ?string $canonicalUrl = null,
        public ?string $pageUrl = null,
    ) {
        self::assertDirectives($this->directives);
    }

    private static function assertDirectives(mixed $directives): void
    {
        if (!is_array($directives) || !array_is_list($directives)) {
            throw SeoInvalidArgumentException::invalidValue('directives', 'Expected a list of strings.');
        }

        foreach ($directives as $index => $directive) {
            if (!is_string($directive)) {
                throw SeoInvalidArgumentException::invalidValue("directives.{$index}", 'Expected a string.');
            }
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'directives' => $this->directives,
            'canonical_url' => $this->canonicalUrl,
            'page_url' => $this->pageUrl,
        ];
    }
}
