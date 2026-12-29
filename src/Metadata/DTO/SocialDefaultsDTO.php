<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ImageSize;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * The sharing values of a page that MetaGeneratorService cannot take from its title, description, and canonical URL.
 *
 * Without $twitterCard, a page with an image gets `summary_large_image`, and a page without one gets `summary`.
 * An empty string leaves out its tag, as in FluentSeoBuilder. For $imageAlt, it leaves out the alt tags of both Open Graph and Twitter. Only
 * $imageUrl does not accept an empty string: use null for no image.
 * $imageWidth and $imageHeight are the size of the image in pixels.
 */
final readonly class SocialDefaultsDTO implements \JsonSerializable
{
    public ?string $imageUrl;

    /** @throws SeoInvalidArgumentException when $imageUrl is not null and not an absolute HTTP or HTTPS URL, or a size is below 1 */
    public function __construct(
        ?string $imageUrl = null,
        public ?string $imageAlt = null,
        public string $type = 'website',
        public ?string $siteName = null,
        public ?string $locale = null,
        public ?string $twitterCard = null,
        public ?string $twitterSite = null,
        public ?string $twitterCreator = null,
        public ?int $imageWidth = null,
        public ?int $imageHeight = null,
    ) {
        $this->imageUrl = $imageUrl === null ? null : BlankText::trimUrl($imageUrl);
        if ($this->imageUrl !== null && !HttpUrlValidator::isValid($this->imageUrl)) {
            throw SeoInvalidArgumentException::invalidUrl($this->imageUrl, field: 'imageUrl');
        }
        ImageSize::requirePositive($this->imageWidth, 'imageWidth');
        ImageSize::requirePositive($this->imageHeight, 'imageHeight');
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'image_url' => $this->imageUrl,
            'image_alt' => $this->imageAlt,
            'type' => $this->type,
            'site_name' => $this->siteName,
            'locale' => $this->locale,
            'twitter_card' => $this->twitterCard,
            'twitter_site' => $this->twitterSite,
            'twitter_creator' => $this->twitterCreator,
            'image_width' => $this->imageWidth,
            'image_height' => $this->imageHeight,
        ];
    }
}
