<?php

declare(strict_types=1);

namespace Maatify\Seo\Hreflang\Builder;

use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\Hreflang\Mapper\HreflangLinkRenderer;

/** Collects the language versions of one page, then returns them as links, HTML tags, or an HTTP `Link` header value. */
final class HreflangLinkBuilder
{
    /** @var array<string, HreflangLinkDTO> */
    private array $links = [];

    /**
     * Adds the URL of one language. A language that exists already keeps its first URL, and the new one is not checked.
     * To change it, use replace().
     *
     * @throws SeoInvalidArgumentException when the code is not a language code or `x-default`, or the URL is not an absolute HTTP or HTTPS URL
     */
    public function add(string $hreflang, string $url): self
    {
        $normalizedHreflang = HreflangLinkDTO::normalizeHreflang($hreflang);
        if ($normalizedHreflang === '') {
            throw SeoInvalidArgumentException::emptyField('hreflang');
        }

        if (isset($this->links[$normalizedHreflang])) {
            return $this;
        }

        $this->links[$normalizedHreflang] = new HreflangLinkDTO($normalizedHreflang, $url);

        return $this;
    }

    /**
     * Adds several languages with the rules of add(). Each entry is a URL with its code as the key, an array with `hreflang` and `url`, or a
     * HreflangLinkDTO.
     *
     * @param array<int|string, HreflangLinkDTO|array{hreflang?: mixed, url?: mixed}|string> $links
     * @param string $field the name of the list in an error
     * @throws SeoInvalidArgumentException with the position of the wrong link
     */
    public function addMany(array $links, string $field = 'links'): self
    {
        foreach ($links as $key => $link) {
            try {
                $this->addLink($key, $link);
            } catch (SeoInvalidArgumentException $exception) {
                throw SeoInvalidArgumentException::inEntry("{$field}.{$key}", $exception);
            }
        }

        return $this;
    }

    private function addLink(int|string $key, mixed $link): void
    {
        if ($link instanceof HreflangLinkDTO) {
            $this->add($link->hreflang, $link->url);

            return;
        }

        if (is_string($key) && is_string($link)) {
            $this->add($key, $link);

            return;
        }

        if (!is_array($link)) {
            throw SeoInvalidArgumentException::invalidValue('link', 'Expected array with hreflang and url values, HreflangLinkDTO, or hreflang => url pair.');
        }

        if (!is_string($link['hreflang'] ?? null)) {
            throw SeoInvalidArgumentException::invalidValue('hreflang', 'Expected a non-empty string.');
        }

        if (!is_string($link['url'] ?? null)) {
            throw SeoInvalidArgumentException::invalidValue('url', 'Expected a non-empty string URL.');
        }

        $this->add($link['hreflang'], $link['url']);
    }

    /**
     * Sets the page for users whose language has no version.
     *
     * @throws SeoInvalidArgumentException when the URL is not an absolute HTTP or HTTPS URL
     */
    public function xDefault(string $url): self
    {
        return $this->replace('x-default', $url);
    }

    /**
     * Sets the URL of a language, also when it exists already.
     *
     * @throws SeoInvalidArgumentException when the code is not a language code or `x-default`, or the URL is not an absolute HTTP or HTTPS URL
     */
    public function replace(string $hreflang, string $url): self
    {
        $link = new HreflangLinkDTO($hreflang, $url);
        $this->links[$link->hreflang] = $link;

        return $this;
    }

    /**
     * Returns the links in the order that you added them.
     *
     * @return list<HreflangLinkDTO>
     */
    public function all(): array
    {
        return array_values($this->links);
    }

    /**
     * @return list<array{hreflang: string, url: string}>
     */
    public function toArray(): array
    {
        return array_map(
            static fn(HreflangLinkDTO $link): array => $link->toArray(),
            $this->all(),
        );
    }

    /** Returns one `<link rel="alternate">` tag for each language. */
    public function render(): string
    {
        return (new HreflangLinkRenderer())->render($this->all());
    }

    /**
     * Returns the value of an HTTP `Link` header, for files without HTML such as a PDF.
     * Returns an empty string when there are no links.
     *
     * @throws SeoInvalidArgumentException when a URL host is not ASCII
     */
    public function toLinkHeader(): string
    {
        $values = [];
        foreach ($this->all() as $link) {
            $values[] = HttpUrlEncoder::toLinkHeaderTarget($link->url) . '; rel="alternate"; hreflang="' . $link->hreflang . '"';
        }

        return implode(', ', $values);
    }

    /** Writes a code in its usual form, such as `en-US` for `EN_us`. */
    public static function normalizeHreflang(string $hreflang): string
    {
        return HreflangLinkDTO::normalizeHreflang($hreflang);
    }
}
