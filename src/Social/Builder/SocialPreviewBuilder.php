<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Social\ValueObject\SocialMetaCollection;
use Maatify\Seo\Social\ValueObject\SocialMetaRenderOutput;

/** Builds Open Graph and Twitter Card tags together from the same title, description, and image. */
final class SocialPreviewBuilder
{
    private OpenGraphBuilder $openGraph;
    private TwitterCardBuilder $twitter;

    public function __construct()
    {
        $this->openGraph = new OpenGraphBuilder();
        $this->twitter = new TwitterCardBuilder();
    }

    /** Returns the Open Graph builder of this object, for the tags that have no method here. A change to it is part of the output. */
    public function openGraph(): OpenGraphBuilder
    {
        return $this->openGraph;
    }

    /** Returns the Twitter Card builder of this object, for the tags that have no method here. A change to it is part of the output. */
    public function twitter(): TwitterCardBuilder
    {
        return $this->twitter;
    }

    public function setTitle(string $title): static
    {
        $this->openGraph->setTitle($title);
        $this->twitter->setTitle($title);

        return $this;
    }

    public function setDescription(string $description): static
    {
        $this->openGraph->setDescription($description);
        $this->twitter->setDescription($description);

        return $this;
    }

    /**
     * Sets `og:url`. X has no tag for the URL.
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function setUrl(string $url): static
    {
        $this->openGraph->setUrl($url);

        return $this;
    }

    /**
     * Sets the image of both networks, and replaces every Open Graph image that you set before.
     *
     * @throws SeoInvalidArgumentException When a URL text is not blank and not a valid absolute HTTP or HTTPS URL.
     */
    public function setImage(string|SocialImage $image): static
    {
        $this->openGraph->setImage($image);
        $this->twitter->setImage($image);

        return $this;
    }

    public function setSiteName(string $siteName): static
    {
        $this->openGraph->setSiteName($siteName);

        return $this;
    }

    public function setLocale(string $locale): static
    {
        $this->openGraph->setLocale($locale);

        return $this;
    }

    /** @param string $card `summary`, `summary_large_image`, `player`, or `app`; it is not checked */
    public function setTwitterCard(string $card): static
    {
        $this->twitter->setCard($card);

        return $this;
    }

    /** @param string $site the account of the site, such as `@example` */
    public function setTwitterSite(string $site): static
    {
        $this->twitter->setSite($site);

        return $this;
    }

    /** @param string $creator the account of the author, such as `@example` */
    public function setTwitterCreator(string $creator): static
    {
        $this->twitter->setCreator($creator);

        return $this;
    }

    public function toCollection(): SocialMetaCollection
    {
        return new SocialMetaCollection([...$this->openGraph->toCollection()->all(), ...$this->twitter->toCollection()->all()]);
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
}
