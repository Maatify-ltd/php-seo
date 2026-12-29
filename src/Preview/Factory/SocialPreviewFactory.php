<?php

declare(strict_types=1);

namespace Maatify\Seo\Preview\Factory;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Preview\DTO\SocialPreviewDTO;
use Maatify\Seo\Preview\Service\PreviewInput;

/** Builds the data of a social share preview for your admin page. */
final class SocialPreviewFactory
{
    /** Does the same as fromMetaTags() with the metadata of a page preset. */
    public static function fromPreset(SeoPagePresetOutputDTO $preset, ?string $siteName = null): SocialPreviewDTO
    {
        return self::fromMetaTags($preset->metaTags, $siteName);
    }

    /**
     * Uses the Open Graph values, then the Twitter values, then those of the page.
     * Null or a blank text for the site name uses the one of the metadata.
     */
    public static function fromMetaTags(MetaTagsDTO $metaTags, ?string $siteName = null): SocialPreviewDTO
    {
        return self::fromArray(['site_name' => $siteName] + $metaTags->jsonSerialize());
    }

    /**
     * Reads `title`, `description`, `image_url`, `url`, `type`, `site_name`, and `twitter_card`.
     *
     * The option names of the page presets work too: `imageUrl`, `canonicalUrl`, `openGraphType`, `siteName`, and `twitterCard`.
     * So do the keys of a serialized MetaTagsDTO. Its Open Graph values, then its Twitter values, come before the title, description, and canonical
     * URL of the page.
     * A blank value is skipped when another key has a filled one, and a value that is not a string is ignored. A missing type is `website`.
     *
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): SocialPreviewDTO
    {
        $title = PreviewInput::text($input, 'open_graph_title', 'openGraphTitle', 'twitter_title', 'twitterTitle', 'title') ?? '';
        $description = PreviewInput::text($input, 'open_graph_description', 'openGraphDescription', 'twitter_description', 'twitterDescription', 'description');
        $imageUrl = PreviewInput::text($input, 'image_url', 'open_graph_image', 'openGraphImage', 'imageUrl', 'twitter_image', 'twitterImage');
        $url = PreviewInput::text($input, 'url', 'open_graph_url', 'openGraphUrl', 'canonical_url', 'canonicalUrl');
        $type = PreviewInput::text($input, 'type', 'open_graph_type', 'openGraphType') ?? 'website';
        $siteName = PreviewInput::text($input, 'site_name', 'siteName', 'open_graph_site_name', 'openGraphSiteName');
        $twitterCard = PreviewInput::text($input, 'twitter_card', 'twitterCard');

        return new SocialPreviewDTO($title, $description, $imageUrl, $url, $type, $siteName, $twitterCard, self::warnings($title, $description, $imageUrl, $url));
    }

    /** @return list<string> */
    private static function warnings(string $title, ?string $description, ?string $imageUrl, ?string $url): array
    {
        $warnings = [];
        if (BlankText::isBlank($title)) {
            $warnings[] = 'Missing title.';
        }
        if ($description === null || BlankText::isBlank($description)) {
            $warnings[] = 'Missing description.';
        }
        if ($imageUrl === null || BlankText::isBlank($imageUrl)) {
            $warnings[] = 'Missing image URL.';
        }
        if ($url === null || BlankText::isBlank($url)) {
            $warnings[] = 'Missing URL.';
        }
        return $warnings;
    }
}
