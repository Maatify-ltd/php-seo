<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\Builder;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Common\Service\ImageSize;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Social\ValueObject\SocialMetaCollection;
use Maatify\Seo\Social\ValueObject\SocialMetaRenderOutput;
use Maatify\Seo\Social\ValueObject\SocialMetaTag;

/** Builds the Twitter Card tags of a page, apart from the rest of its head. */
final class TwitterCardBuilder
{
    private ?string $card = null;
    private ?string $site = null;
    private ?string $creator = null;
    private ?string $title = null;
    private ?string $description = null;
    private ?SocialImage $image = null;
    private ?string $imageAlt = null;
    private bool $imageAltExplicit = false;
    private ?string $player = null;
    private ?int $playerWidth = null;
    private ?int $playerHeight = null;
    private ?string $appNameIphone = null;
    private ?string $appIdIphone = null;
    private ?string $appUrlIphone = null;
    private ?string $appNameIpad = null;
    private ?string $appIdIpad = null;
    private ?string $appUrlIpad = null;
    private ?string $appNameGoogleplay = null;
    private ?string $appIdGoogleplay = null;
    private ?string $appUrlGoogleplay = null;

    public function __construct() {}

    /** @param string $card `summary`, `summary_large_image`, `player`, or `app`; it is not checked */
    public function setCard(string $card): static
    {
        $this->card = $card;

        return $this;
    }

    /** @param string $site the account of the site, such as `@example` */
    public function setSite(string $site): static
    {
        $this->site = $site;

        return $this;
    }

    /** @param string $creator the account of the author, such as `@example` */
    public function setCreator(string $creator): static
    {
        $this->creator = $creator;

        return $this;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Sets the image. Its alt text is used too, unless you call setImageAlt().
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function setImage(string|SocialImage $image): static
    {
        $this->image = $this->normalizeImage($image);

        if (! $this->imageAltExplicit) {
            $this->imageAlt = $this->image->getAlt();
        }

        return $this;
    }

    /** Sets the alt text, which stays when setImage() is called later. */
    public function setImageAlt(string $alt): static
    {
        $this->imageAlt = $alt;
        $this->imageAltExplicit = true;

        return $this;
    }

    /**
     * Sets the URL of the player. A blank text leaves out the tag and the size of the player.
     *
     * @throws SeoInvalidArgumentException When another value is not a valid absolute HTTP or HTTPS URL.
     */
    public function setPlayer(string $player): static
    {
        $this->player = HttpUrlValidator::requireValidOrBlank($player, 'twitter:player');

        return $this;
    }

    /** @throws SeoInvalidArgumentException When the width is below 1. */
    public function setPlayerWidth(int $width): static
    {
        ImageSize::requirePositive($width, 'twitter:player:width');
        $this->playerWidth = $width;

        return $this;
    }

    /** @throws SeoInvalidArgumentException When the height is below 1. */
    public function setPlayerHeight(int $height): static
    {
        ImageSize::requirePositive($height, 'twitter:player:height');
        $this->playerHeight = $height;

        return $this;
    }

    public function setAppNameIphone(string $name): static
    {
        $this->appNameIphone = $name;

        return $this;
    }

    public function setAppIdIphone(string $id): static
    {
        $this->appIdIphone = $id;

        return $this;
    }

    /**
     * @param string $url the link that opens the page in the app, such as `example://product/5`; it is not checked, because it can have its own
     *   scheme
     */
    public function setAppUrlIphone(string $url): static
    {
        $this->appUrlIphone = $url;

        return $this;
    }

    public function setAppNameIpad(string $name): static
    {
        $this->appNameIpad = $name;

        return $this;
    }

    public function setAppIdIpad(string $id): static
    {
        $this->appIdIpad = $id;

        return $this;
    }

    /**
     * @param string $url the link that opens the page in the app, such as `example://product/5`; it is not checked, because it can have its own
     *   scheme
     */
    public function setAppUrlIpad(string $url): static
    {
        $this->appUrlIpad = $url;

        return $this;
    }

    public function setAppNameGoogleplay(string $name): static
    {
        $this->appNameGoogleplay = $name;

        return $this;
    }

    public function setAppIdGoogleplay(string $id): static
    {
        $this->appIdGoogleplay = $id;

        return $this;
    }

    /**
     * @param string $url the link that opens the page in the app, such as `example://product/5`; it is not checked, because it can have its own
     *   scheme
     */
    public function setAppUrlGoogleplay(string $url): static
    {
        $this->appUrlGoogleplay = $url;

        return $this;
    }

    /**
     * Returns the tags of the values that you set. A blank value gives no tag, and the size of the player needs setPlayer().
     * An alt text without setImage() stays, because X shows the Open Graph image of a page that has no image of its own for X.
     */
    public function toCollection(): SocialMetaCollection
    {
        $tags = [];

        $this->addTagWhenPresent($tags, 'twitter:card', $this->card);
        $this->addTagWhenPresent($tags, 'twitter:site', $this->site);
        $this->addTagWhenPresent($tags, 'twitter:creator', $this->creator);
        $this->addTagWhenPresent($tags, 'twitter:title', $this->title);
        $this->addTagWhenPresent($tags, 'twitter:description', $this->description);

        $hasImage = $this->image !== null && !BlankText::isBlank($this->image->getUrl());
        if ($hasImage) {
            $tags[] = new SocialMetaTag('twitter:image', $this->image->getUrl(), 'name');
        }

        if ($hasImage || $this->image === null) {
            $this->addTagWhenPresent($tags, 'twitter:image:alt', $this->imageAlt);
        }
        $this->addTagWhenPresent($tags, 'twitter:player', $this->player);

        $hasPlayer = $this->player !== null && !BlankText::isBlank($this->player);
        if ($hasPlayer && $this->playerWidth !== null) {
            $tags[] = new SocialMetaTag('twitter:player:width', (string) $this->playerWidth, 'name');
        }

        if ($hasPlayer && $this->playerHeight !== null) {
            $tags[] = new SocialMetaTag('twitter:player:height', (string) $this->playerHeight, 'name');
        }

        $this->addTagWhenPresent($tags, 'twitter:app:name:iphone', $this->appNameIphone);
        $this->addTagWhenPresent($tags, 'twitter:app:id:iphone', $this->appIdIphone);
        $this->addTagWhenPresent($tags, 'twitter:app:url:iphone', $this->appUrlIphone);
        $this->addTagWhenPresent($tags, 'twitter:app:name:ipad', $this->appNameIpad);
        $this->addTagWhenPresent($tags, 'twitter:app:id:ipad', $this->appIdIpad);
        $this->addTagWhenPresent($tags, 'twitter:app:url:ipad', $this->appUrlIpad);
        $this->addTagWhenPresent($tags, 'twitter:app:name:googleplay', $this->appNameGoogleplay);
        $this->addTagWhenPresent($tags, 'twitter:app:id:googleplay', $this->appIdGoogleplay);
        $this->addTagWhenPresent($tags, 'twitter:app:url:googleplay', $this->appUrlGoogleplay);

        return new SocialMetaCollection($tags);
    }

    public function toRenderOutput(): SocialMetaRenderOutput
    {
        return new SocialMetaRenderOutput($this->toCollection());
    }

    /**
     * @return list<array{name: string, content: string, attribute: string}>
     */
    public function toArray(): array
    {
        return $this->toCollection()->toArray();
    }

    /** Returns the tags with escaped values, so print them as they are. */
    public function toHtml(string $separator = "\n"): string
    {
        return $this->toCollection()->toHtml($separator);
    }

    private function normalizeImage(string|SocialImage $image): SocialImage
    {
        if ($image instanceof SocialImage) {
            return $image;
        }

        return new SocialImage($image);
    }

    /** @param list<SocialMetaTag> $tags */
    private function addTagWhenPresent(array &$tags, string $name, ?string $content): void
    {
        if ($content !== null && !BlankText::isBlank($content)) {
            $tags[] = new SocialMetaTag($name, $content, 'name');
        }
    }
}
