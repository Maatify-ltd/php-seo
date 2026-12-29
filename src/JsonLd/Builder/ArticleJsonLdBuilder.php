<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds an Article, BlogPosting, or NewsArticle, including paywalled content. */
final class ArticleJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    private const TYPE_ARTICLE = 'Article';
    private const TYPE_BLOG_POSTING = 'BlogPosting';
    private const TYPE_NEWS_ARTICLE = 'NewsArticle';

    /** @var array<int, string> */
    private const SUPPORTED_TYPES = [
        self::TYPE_ARTICLE,
        self::TYPE_BLOG_POSTING,
        self::TYPE_NEWS_ARTICLE,
    ];

    /** @throws SeoInvalidArgumentException for a type that has no factory method here */
    public function __construct(string $type = self::TYPE_ARTICLE)
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => self::supportedType($type),
        ]);
    }

    public static function article(): self
    {
        return new self(self::TYPE_ARTICLE);
    }

    public static function blogPosting(): self
    {
        return new self(self::TYPE_BLOG_POSTING);
    }

    public static function newsArticle(): self
    {
        return new self(self::TYPE_NEWS_ARTICLE);
    }

    /**
     * For a type that has no `as...()` method here, use `set('@type', ...)`.
     *
     * @throws SeoInvalidArgumentException When the type has no `as...()` method here.
     */
    public function setType(string $type): static
    {
        return $this->set('@type', self::supportedType($type));
    }

    public function asArticle(): static
    {
        return $this->setType(self::TYPE_ARTICLE);
    }

    public function asBlogPosting(): static
    {
        return $this->setType(self::TYPE_BLOG_POSTING);
    }

    public function asNewsArticle(): static
    {
        return $this->setType(self::TYPE_NEWS_ARTICLE);
    }

    public function setHeadline(string $headline): static
    {
        return $this->set('headline', $headline);
    }

    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /**
     * @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }

    /**
     * The same as setImage() with a list.
     *
     * @param array<int, string> $images
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setImages(array $images): static
    {
        /** @var list<string> $list An array with a string key is one image, as in setImage(). */
        $list = $this->reindexList($this->requireTexts($images, 'image'));

        return $this->setImage($list);
    }

    /**
     * Text becomes a `Person` with that name. `Person` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $author
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAuthor(string|array|JsonLdBuilderInterface $author): static
    {
        return $this->set('author', $this->normalizeTypedValues($author, 'Person'));
    }

    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }

    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }

    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDateModified(string $dateModified): static
    {
        return $this->set('dateModified', $dateModified);
    }

    /**
     * Text becomes a `WebPage` with that `@id`. `WebPage` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $mainEntityOfPage
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setMainEntityOfPage(string|array|JsonLdBuilderInterface $mainEntityOfPage): static
    {
        return $this->set('mainEntityOfPage', $this->normalizeTypedValues($mainEntityOfPage, 'WebPage', '@id'));
    }

    public function setArticleSection(string $articleSection): static
    {
        return $this->set('articleSection', $articleSection);
    }

    /**
     * @param string|array<int, string> $keywords
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setKeywords(string|array $keywords): static
    {
        return $this->set('keywords', $this->requireTexts($keywords, 'keywords'));
    }

    /** Use `false` when the article, or a part of it, needs a subscription or a registration. */
    public function setIsAccessibleForFree(bool $isAccessibleForFree): static
    {
        return $this->set('isAccessibleForFree', $isAccessibleForFree);
    }

    /**
     * Sets the parts of the page, such as each paid section with its `isAccessibleForFree` and `cssSelector`.
     * `WebPageElement` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasPart
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setHasPart(array|JsonLdBuilderInterface $hasPart): static
    {
        return $this->set('hasPart', $this->normalizeTypedValues($hasPart, 'WebPageElement'));
    }

    /**
     * Sets the parts that a voice assistant can read aloud, as CSS selectors such as `.headline`. Each text becomes a
     * `SpeakableSpecification`, which is also the default type of an array.
     * Google offers this feature as a beta, for English content in the United States.
     * For XPath, pass an array with `xpath`.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $speakable
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSpeakable(string|array|JsonLdBuilderInterface $speakable): static
    {
        return $this->set('speakable', $this->normalizeTypedValues($speakable, 'SpeakableSpecification', 'cssSelector'));
    }

    /** @throws SeoInvalidArgumentException */
    private static function supportedType(string $type): string
    {
        if (!in_array($type, self::SUPPORTED_TYPES, true)) {
            throw SeoInvalidArgumentException::invalidValue('@type', "[{$type}] is not one of " . implode(', ', self::SUPPORTED_TYPES) . ". For another type, use set('@type', ...).");
        }

        return $type;
    }
}
