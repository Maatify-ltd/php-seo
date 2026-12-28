<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\ValueObject;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ImageSize;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** A social image and its optional properties, such as the size and the alt text. */
final class SocialImage
{
    private readonly string $url;
    private ?string $secureUrl = null;
    private ?string $type = null;
    private ?int $width = null;
    private ?int $height = null;
    private ?string $alt = null;

    /** @throws SeoInvalidArgumentException When the value is not a valid absolute HTTP or HTTPS URL. */
    public function __construct(string $url)
    {
        $this->url = HttpUrlValidator::requireValidOrBlank($url, 'image');
    }

    /** @throws SeoInvalidArgumentException When the value is not a valid absolute HTTP or HTTPS URL. */
    public function setSecureUrl(string $secureUrl): static
    {
        $this->secureUrl = HttpUrlValidator::requireValidOrBlank($secureUrl, 'image secureUrl');

        return $this;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /** @throws SeoInvalidArgumentException When the value is below 1. */
    public function setWidth(int $width): static
    {
        ImageSize::requirePositive($width, 'image width');
        $this->width = $width;

        return $this;
    }

    /** @throws SeoInvalidArgumentException When the value is below 1. */
    public function setHeight(int $height): static
    {
        ImageSize::requirePositive($height, 'image height');
        $this->height = $height;

        return $this;
    }

    public function setAlt(string $alt): static
    {
        $this->alt = $alt;

        return $this;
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
