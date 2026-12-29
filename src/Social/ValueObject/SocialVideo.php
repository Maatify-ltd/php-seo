<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\ValueObject;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ImageSize;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** An `og:video` file and its optional properties. */
final readonly class SocialVideo
{
    public string $url;
    public ?string $secureUrl;

    /**
     * The width and height are in pixels. A blank URL is accepted, and OpenGraphBuilder then writes no tag of this video.
     *
     * @throws SeoInvalidArgumentException When another URL is not a valid absolute HTTP or HTTPS URL, or the width or height is below 1.
     */
    public function __construct(
        string $url,
        ?string $secureUrl = null,
        public ?string $type = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $alt = null,
    ) {
        $this->url = HttpUrlValidator::requireValidOrBlank($url, 'video');
        $this->secureUrl = HttpUrlValidator::requireValidOrBlank($secureUrl, 'video secureUrl');
        ImageSize::requirePositive($width, 'video width');
        ImageSize::requirePositive($height, 'video height');
    }
}
