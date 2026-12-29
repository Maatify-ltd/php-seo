<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\ValueObject;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** An ordered list of social meta tags. */
final readonly class SocialMetaCollection
{
    /** @var list<SocialMetaTag> */
    private array $tags;

    /**
     * @param array<array-key, SocialMetaTag> $tags in the order of the output. The keys are not used.
     * @throws SeoInvalidArgumentException when an entry has another type
     */
    public function __construct(array $tags = [])
    {
        ListItems::requireInstances($tags, SocialMetaTag::class, 'tags');
        $this->tags = array_values($tags);
    }

    /**
     * @return list<SocialMetaTag>
     */
    public function all(): array
    {
        return $this->tags;
    }

    /**
     * @return list<array{name: string, content: string, attribute: string}>
     */
    public function toArray(): array
    {
        return array_map(static fn(SocialMetaTag $tag): array => $tag->toArray(), $this->tags);
    }

    /** Returns the tags with escaped values, so print them as they are. */
    public function toHtml(string $separator = "\n"): string
    {
        return implode($separator, array_map(static fn(SocialMetaTag $tag): string => $tag->toHtml(), $this->tags));
    }

    public function isEmpty(): bool
    {
        return $this->tags === [];
    }

    public function count(): int
    {
        return count($this->tags);
    }
}
