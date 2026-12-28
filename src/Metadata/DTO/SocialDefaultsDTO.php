<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\DTO;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ImageSize;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * The sharing values of a page that MetaGeneratorService cannot take from its title, description, and canonical URL.
 *
 * Without $twitterCard, a page with an image gets `summary_large_image`, and a page without one gets `summary`.
 * An empty string leaves out its tag, as in FluentSeoBuilder. For $imageAlt, it leaves out the alt tags of both
 * Open Graph and Twitter. $imageWidth and $imageHeight are the size of the image in pixels. Only $imageUrl does not accept it: use null for no image.
 */
final readonly class SocialDefaultsDTO
{
    public function __construct(
        public ?string $imageUrl = null,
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
        if ($this->imageUrl !== null && !HttpUrlValidator::isValid($this->imageUrl)) {
            throw SeoInvalidArgumentException::invalidUrl($this->imageUrl, field: 'imageUrl');
        }
        ImageSize::requirePositive($this->imageWidth, 'imageWidth');
        ImageSize::requirePositive($this->imageHeight, 'imageHeight');
    }
}
