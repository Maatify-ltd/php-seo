<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\ValueObject;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ImageSize;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A social image and its optional properties, such as the size and the alt text. */
final readonly class SocialImage
{
    private string $url;
    private ?string $secureUrl;

    /**
     * The width and height are in pixels. A blank URL is accepted, and the builders then write no tag of this image.
     *
     * @throws SeoInvalidArgumentException When another URL is not a valid absolute HTTP or HTTPS URL, or the width or height is below 1.
     */
    public function __construct(
        string $url,
        ?string $secureUrl = null,
        private ?string $type = null,
        private ?int $width = null,
        private ?int $height = null,
        private ?string $alt = null,
    ) {
        $this->url = HttpUrlValidator::requireValidOrBlank($url, 'image');
        $this->secureUrl = HttpUrlValidator::requireValidOrBlank($secureUrl, 'image secureUrl');
        ImageSize::requirePositive($width, 'image width');
        ImageSize::requirePositive($height, 'image height');
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getSecureUrl(): ?string
    {
        return $this->secureUrl;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function getWidth(): ?int
    {
        return $this->width;
    }

    public function getHeight(): ?int
    {
        return $this->height;
    }

    public function getAlt(): ?string
    {
        return $this->alt;
    }

    /**
     * @return array{url: string, secure_url?: string, type?: string, width?: int, height?: int, alt?: string}
     */
    public function toArray(): array
    {
        $image = ['url' => $this->url];

        if ($this->secureUrl !== null) {
            $image['secure_url'] = $this->secureUrl;
        }

        if ($this->type !== null) {
            $image['type'] = $this->type;
        }

        if ($this->width !== null) {
            $image['width'] = $this->width;
        }

        if ($this->height !== null) {
            $image['height'] = $this->height;
        }

        if ($this->alt !== null) {
            $image['alt'] = $this->alt;
        }

        return $image;
    }
}
