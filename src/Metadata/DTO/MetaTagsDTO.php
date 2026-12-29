<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The final metadata of one page: title, description, canonical, robots, Open Graph, Twitter, and site values. */
final readonly class MetaTagsDTO implements \JsonSerializable
{
    /**
     * @param list<array{name: string, content: string}> $siteVerifications the tags that prove who owns the site
     * @param list<array{name: string, content: string}> $openGraphTags more `property` tags, such as `product:price:amount`; they follow the other Open Graph tags
     * @param list<array{name: string, content: string}> $crawlerRobots the robots tags that only one crawler follows, such as `bingbot`
     * @throws SeoInvalidArgumentException when a tag is not an array with the texts `name` and `content`
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public ?string $canonicalUrl,
        public string $robots = 'index,follow',
        public ?string $openGraphTitle = null,
        public ?string $openGraphDescription = null,
        public ?string $openGraphUrl = null,
        public ?string $twitterTitle = null,
        public ?string $twitterDescription = null,
        public ?string $openGraphType = null,
        public ?string $openGraphImage = null,
        public ?string $twitterCard = null,
        public ?string $twitterImage = null,
        public ?string $openGraphSiteName = null,
        public ?string $openGraphLocale = null,
        public ?string $openGraphImageAlt = null,
        public ?string $twitterSite = null,
        public ?string $twitterCreator = null,
        public ?string $twitterImageAlt = null,
        public ?string $faviconUrl = null,
        public array $siteVerifications = [],
        public ?int $openGraphImageWidth = null,
        public ?int $openGraphImageHeight = null,
        public array $openGraphTags = [],
        public array $crawlerRobots = [],
    ) {
        foreach (['siteVerifications' => $siteVerifications, 'openGraphTags' => $openGraphTags, 'crawlerRobots' => $crawlerRobots] as $field => $tags) {
            ListItems::requireTags($tags, ['name', 'content'], $field);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'canonical_url' => $this->canonicalUrl,
            'robots' => $this->robots,
            'open_graph_title' => $this->openGraphTitle,
            'open_graph_description' => $this->openGraphDescription,
            'open_graph_url' => $this->openGraphUrl,
            'twitter_title' => $this->twitterTitle,
            'twitter_description' => $this->twitterDescription,
            'open_graph_type' => $this->openGraphType,
            'open_graph_image' => $this->openGraphImage,
            'twitter_card' => $this->twitterCard,
            'twitter_image' => $this->twitterImage,
            'open_graph_site_name' => $this->openGraphSiteName,
            'open_graph_locale' => $this->openGraphLocale,
            'open_graph_image_alt' => $this->openGraphImageAlt,
            'twitter_site' => $this->twitterSite,
            'twitter_creator' => $this->twitterCreator,
            'twitter_image_alt' => $this->twitterImageAlt,
            'favicon_url' => $this->faviconUrl,
            'site_verifications' => $this->siteVerifications,
            'open_graph_image_width' => $this->openGraphImageWidth,
            'open_graph_image_height' => $this->openGraphImageHeight,
            'open_graph_tags' => $this->openGraphTags,
            'crawler_robots' => $this->crawlerRobots,
        ];
    }
}
