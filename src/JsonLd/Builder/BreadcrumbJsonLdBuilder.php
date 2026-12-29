<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a BreadcrumbList: the path from the home page to the current page. */
final class BreadcrumbJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [],
        ]);
    }

    /**
     * Adds a breadcrumb: first its name, then its URL. The `addItem()` of ItemListJsonLdBuilder takes the item first.
     *
     * @param string|null $url null omits `item`, which Google allows for the last breadcrumb only. Another text is not checked as a URL.
     * @throws SeoInvalidArgumentException When the name or URL is blank, or the breadcrumb before this one has no URL.
     */
    public function addItem(string $name, ?string $url = null): static
    {
        if (BlankText::isBlank($name)) {
            throw SeoInvalidArgumentException::emptyField('name');
        }

        if ($url !== null && BlankText::isBlank($url)) {
            throw SeoInvalidArgumentException::invalidValue('url', 'Expected a URL, or null for the last breadcrumb.');
        }

        $items = $this->existingValues('itemListElement');

        $previous = $items === [] ? null : $items[array_key_last($items)];
        if (is_array($previous) && !array_key_exists('item', $previous)) {
            throw SeoInvalidArgumentException::invalidValue('itemListElement', 'Only the last breadcrumb may omit its URL.');
        }

        $item = [
            '@type' => 'ListItem',
            'position' => count($items) + 1,
            'name' => $name,
        ];
        if ($url !== null) {
            $item['item'] = $url;
        }
        $items[] = $item;

        return $this->set('itemListElement', $items);
    }

    /**
     * The same as addItem().
     *
     * @throws SeoInvalidArgumentException When the name or URL is blank, or the breadcrumb before this one has no URL.
     */
    public function addBreadcrumb(string $name, ?string $url = null): static
    {
        return $this->addItem($name, $url);
    }

    /**
     * Adds breadcrumbs after the ones that are there. The items before an invalid one stay added.
     *
     * @param array<mixed> $items a list of `['name' => string, 'url' => string|null]`
     * @throws SeoInvalidArgumentException When an item has no name, has a blank URL, or follows a breadcrumb without a URL.
     */
    public function addItems(array $items): static
    {
        foreach ($items as $index => $item) {
            $name = is_array($item) ? $item['name'] ?? null : null;
            $url = is_array($item) ? $item['url'] ?? null : null;
            if (!is_string($name) || BlankText::isBlank($name) || ($url !== null && (!is_string($url) || BlankText::isBlank($url)))) {
                throw SeoInvalidArgumentException::invalidValue('items[' . $index . ']', 'Each breadcrumb needs an array with a `name` and a `url`, both strings. The last url may be null.');
            }

            $this->addItem($name, $url);
        }

        return $this;
    }

    public function clearItems(): static
    {
        return $this->set('itemListElement', []);
    }
}
