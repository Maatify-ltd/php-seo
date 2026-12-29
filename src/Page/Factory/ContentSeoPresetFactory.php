<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Factory;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\ProfilePageJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;

/** Page presets for content sites: articles, blog posts, news, author pages, and tag pages. SeoPagePresetFactory lists the options. */
final class ContentSeoPresetFactory
{
    /**
     * Does the same as SeoPagePresetFactory::article(), which lists the keys, with the type `Article`. A `type` key in the data replaces it.
     *
     * @param array<string, mixed> $article
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function article(string $title, ?string $description, array $article, array $options = []): SeoPagePresetOutputDTO
    {
        return SeoPagePresetFactory::article($title, $description, DomainSeoPresetFactoryHelper::withoutNull($article) + ['type' => 'Article'], $options);
    }

    /**
     * Does the same as SeoPagePresetFactory::article(), which lists the keys, with the type `BlogPosting`. A `type` key in the data replaces it.
     *
     * @param array<string, mixed> $post
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function blogPost(string $title, ?string $description, array $post, array $options = []): SeoPagePresetOutputDTO
    {
        return SeoPagePresetFactory::article($title, $description, DomainSeoPresetFactoryHelper::withoutNull($post) + ['type' => 'BlogPosting'], $options);
    }

    /**
     * Does the same as SeoPagePresetFactory::article(), which lists the keys, with the type `NewsArticle`. A `type` key in the data replaces it.
     *
     * @param array<string, mixed> $news
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function newsArticle(string $title, ?string $description, array $news, array $options = []): SeoPagePresetOutputDTO
    {
        return SeoPagePresetFactory::article($title, $description, DomainSeoPresetFactoryHelper::withoutNull($news) + ['type' => 'NewsArticle'], $options);
    }

    /**
     * With the `name` of the author, the page also gets a ProfilePage schema about that Person.
     *
     * @param array<string, mixed> $author
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is wrong, or $author holds an option such as `canonicalUrl` and $options is empty
     */
    public static function authorPage(string $title, ?string $description = null, array $author = [], array $options = []): SeoPagePresetOutputDTO
    {
        DomainSeoPresetFactoryHelper::refuseOptionsAsData($author, $options, 'author');
        if (isset($author['name'])) {
            $page = (new ProfilePageJsonLdBuilder())
                ->setName($title)
                ->setMainEntity(['name' => DomainSeoPresetFactoryHelper::expectString($author['name'], 'author.name')]);
            $canonical = DomainSeoPresetFactoryHelper::canonicalFromOptions($options);

            if ($canonical !== null) {
                $page->setUrl($canonical);
            }

            if ($description !== null && !BlankText::isBlank($description)) {
                $page->setDescription($description);
            }

            $options = DomainSeoPresetFactoryHelper::appendExtraSchema($options, new JsonLdSchemaDTO($page->toArray()));
        }

        return SeoPagePresetFactory::generic($title, $description, $options);
    }

    /**
     * Does the same as SeoPagePresetFactory::category(), which describes the items.
     *
     * @param list<array<string, mixed>|string> $items
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is wrong
     */
    public static function tagPage(string $title, ?string $description = null, array $items = [], array $options = []): SeoPagePresetOutputDTO
    {
        return SeoPagePresetFactory::category($title, $description, $items, $options);
    }
}
