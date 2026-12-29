<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\Builder;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** Builds a canonical URL from a base URL, a path, and the query parameters that you keep. */
final class CanonicalUrlBuilder
{
    private ?string $baseUrl;
    private string $path = '';

    /** @var array<string, string|int|float|bool|null> */
    private array $queryParams = [];

    /** @var list<string>|null */
    private ?array $allowedKeys = null;

    /** @param string|null $baseUrl the start of the URL, as in setBaseUrl(). Without it, build() returns only the path and its query. */
    public function __construct(?string $baseUrl = null)
    {
        $this->baseUrl = $baseUrl;
    }

    /** Sets the start of the URL, such as `https://example.com/en`. build() does not check it. */
    public function setBaseUrl(string $baseUrl): static
    {
        $this->baseUrl = $baseUrl;

        return $this;
    }

    /** Sets the path after the base URL. It goes before a query of the base URL. */
    public function setPath(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    /**
     * Replaces all parameters that you set before. Null as a value removes that parameter from the path and the base URL.
     *
     * @param array<string, string|int|float|bool|null> $queryParams
     */
    public function setQueryParams(array $queryParams): static
    {
        $this->queryParams = $queryParams;

        return $this;
    }

    /** Sets one parameter, and replaces the one with the same name. Null removes it from the path and the base URL. */
    public function addQueryParam(string $key, string|int|float|bool|null $value): static
    {
        $this->queryParams[$key] = $value;

        return $this;
    }

    /** Forgets a parameter that you set. One in the path or the base URL stays; to remove that, add it with null. */
    public function removeQueryParam(string $key): static
    {
        unset($this->queryParams[$key]);

        return $this;
    }

    /** Forgets all parameters that you set. Those in the path and the base URL stay. */
    public function clearQueryParams(): static
    {
        $this->queryParams = [];

        return $this;
    }

    /**
     * Removes every query parameter that is not in the list, also from the query of the path and of the base URL.
     * A parameter that you set after this call stays.
     *
     * @param list<string> $allowedKeys
     * @throws SeoInvalidArgumentException when a parameter name is not a text
     */
    public function preserveQueryParams(array $allowedKeys): static
    {
        ListItems::requireStrings($allowedKeys, 'allowedKeys');
        $this->allowedKeys = $allowedKeys;
        $this->queryParams = array_filter(
            $this->queryParams,
            static fn(int|string $key): bool => self::isNamed((string) $key, $allowedKeys),
            ARRAY_FILTER_USE_KEY,
        );

        return $this;
    }

    /**
     * Returns the URL, or an empty string when no part is set.
     * A parameter that you set replaces one with the same name in the path or the base URL, and null removes it there.
     */
    public function build(): string
    {
        $url = $this->withoutDroppedParameters($this->buildUrlWithoutQueryString());
        $queryString = http_build_query($this->normalizedQueryParams(), '', '&', PHP_QUERY_RFC3986);

        return self::withQuery($url, $queryString);
    }

    /** Returns an empty string when there is no URL to render. */
    public function toHtml(): string
    {
        $url = $this->build();
        if (BlankText::isBlank($url)) {
            return '';
        }

        $href = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<link rel="canonical" href="' . $href . '">';
    }

    /**
     * Returns the value of an HTTP `Link` header, for files without HTML such as a PDF.
     * Returns an empty string when there is no URL.
     *
     * @throws SeoInvalidArgumentException when the URL is not an absolute HTTP or HTTPS URL, or its host is not ASCII
     */
    public function toLinkHeader(): string
    {
        $url = $this->build();

        return BlankText::isBlank($url) ? '' : HttpUrlEncoder::toLinkHeaderTarget($url) . '; rel="canonical"';
    }

    /**
     * Joins the base URL and the path, without the parameters that were set. The queries of the base URL and of the path stay.
     * The path goes before the query and fragment of the base URL, and a fragment of the path wins.
     */
    private function buildUrlWithoutQueryString(): string
    {
        $path = BlankText::trimUrl($this->path);
        if ($this->baseUrl === null) {
            return $path;
        }

        $baseUrl = BlankText::trimUrl($this->baseUrl);

        if ($path === '') {
            return $baseUrl;
        }

        [$base, $fragment] = explode('#', $baseUrl, 2) + [1 => ''];
        [$base, $query] = explode('?', $base, 2) + [1 => ''];
        $url = self::withQuery(rtrim($base, '/') . '/' . ltrim($path, '/'), $query);

        return $fragment === '' || str_contains($url, '#') ? $url : $url . '#' . $fragment;
    }

    private function withoutDroppedParameters(string $url): string
    {
        $parts = explode('#', $url, 2);
        [$address, $query] = explode('?', $parts[0], 2) + [1 => ''];
        $set = array_map(strval(...), array_keys($this->queryParams));
        $kept = array_filter(explode('&', $query), function (string $parameter) use ($set): bool {
            $name = urldecode(explode('=', $parameter, 2)[0]);

            return !self::isNamed($name, $set) && ($this->allowedKeys === null || self::isNamed($name, $this->allowedKeys));
        });
        if (count($kept) === substr_count($query, '&') + 1) {
            return $url;
        }

        return $address . ($kept === [] ? '' : '?' . implode('&', $kept)) . (isset($parts[1]) ? '#' . $parts[1] : '');
    }

    /**
     * Whether a parameter is one of the names, or belongs to one. `size` has `size[]` and `size[0]`, and `size[]` stands
     * for the whole list. `filter[color]` has nothing to do with `filter[brand]`.
     *
     * @param list<string> $names
     */
    private static function isNamed(string $parameter, array $names): bool
    {
        foreach ($names as $name) {
            $list = (str_ends_with($name, '[]') ? substr($name, 0, -2) : $name) . '[';
            if ($parameter === $name || str_starts_with($parameter, $list)) {
                return true;
            }
        }

        return false;
    }

    private static function withQuery(string $url, string $query): string
    {
        if ($query === '') {
            return $url;
        }

        $parts = explode('#', $url, 2);
        $existing = explode('?', $parts[0], 2)[1] ?? null;
        $parts[0] .= match ($existing) {
            null => '?',
            '' => '',
            default => '&',
        } . $query;

        return implode('#', $parts);
    }

    /**
     * @return array<string, string|int|float|bool>
     */
    private function normalizedQueryParams(): array
    {
        $queryParams = [];

        foreach ($this->queryParams as $key => $value) {
            if ($value === null) {
                continue;
            }

            $queryParams[$key] = $value;
        }

        return $queryParams;
    }
}
