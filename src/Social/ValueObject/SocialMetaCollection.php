<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\ValueObject;

/** An ordered list of social meta tags. */
final readonly class SocialMetaCollection
{
    /** @param list<SocialMetaTag> $tags in the order of the output */
    public function __construct(private array $tags = []) {}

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
