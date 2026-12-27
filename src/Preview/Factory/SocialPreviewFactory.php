<?php

declare(strict_types=1);

namespace Maatify\Seo\Preview\Factory;

use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Preview\DTO\SocialPreviewDTO;
use Maatify\Seo\Preview\Service\PreviewInput;

/** Builds the data of a social share preview for your admin page. */
final class SocialPreviewFactory
{
    public static function fromPreset(SeoPagePresetOutputDTO $preset, ?string $siteName = null): SocialPreviewDTO
    {
        return self::fromMetaTags($preset->metaTags, $siteName);
    }

    public static function fromMetaTags(MetaTagsDTO $metaTags, ?string $siteName = null): SocialPreviewDTO
    {
        $title = $metaTags->openGraphTitle ?? $metaTags->twitterTitle ?? $metaTags->title;
        $description = $metaTags->openGraphDescription ?? $metaTags->twitterDescription ?? $metaTags->description;
        $imageUrl = $metaTags->openGraphImage ?? $metaTags->twitterImage;
        $url = $metaTags->openGraphUrl ?? $metaTags->canonicalUrl;

        return new SocialPreviewDTO($title, $description, $imageUrl, $url, $metaTags->openGraphType ?? 'website', $siteName ?? $metaTags->openGraphSiteName, $metaTags->twitterCard, self::warnings($title, $description, $imageUrl, $url));
    }

    /**
     * Reads `title`, `description`, `image_url`, `url`, `type`, `site_name`, and `twitter_card`.
     *
     * The option names of the page presets work too: `imageUrl`, `canonicalUrl`, `openGraphType`, `siteName`, and `twitterCard`.
     * So do `canonical_url`, `open_graph_image`, and `open_graph_type`, the keys of serialized metadata.
     *
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): SocialPreviewDTO
    {
        $title = PreviewInput::text($input, 'title') ?? '';
        $description = PreviewInput::text($input, 'description');
        $imageUrl = PreviewInput::text($input, 'image_url', 'open_graph_image', 'imageUrl');
        $url = PreviewInput::text($input, 'url', 'canonical_url', 'canonicalUrl');
        $type = PreviewInput::text($input, 'type', 'open_graph_type', 'openGraphType') ?? 'website';
        $siteName = PreviewInput::text($input, 'site_name', 'siteName', 'open_graph_site_name', 'openGraphSiteName');
        $twitterCard = PreviewInput::text($input, 'twitter_card', 'twitterCard');

        return new SocialPreviewDTO($title, $description, $imageUrl, $url, $type, $siteName, $twitterCard, self::warnings($title, $description, $imageUrl, $url));
    }

    /** @return list<string> */
    private static function warnings(string $title, ?string $description, ?string $imageUrl, ?string $url): array
    {
        $warnings = [];
        if (trim($title) === '') {
            $warnings[] = 'Missing title.';
        }
        if ($description === null || trim($description) === '') {
            $warnings[] = 'Missing description.';
        }
        if ($imageUrl === null || trim($imageUrl) === '') {
            $warnings[] = 'Missing image URL.';
        }
        if ($url === null || trim($url) === '') {
            $warnings[] = 'Missing URL.';
        }
        return $warnings;
    }
}
