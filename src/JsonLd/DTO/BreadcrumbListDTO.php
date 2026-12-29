<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * The breadcrumbs of one page. Each position is unique.
 *
 * @implements \IteratorAggregate<int, BreadcrumbItemDTO>
 */
final readonly class BreadcrumbListDTO implements \IteratorAggregate, \JsonSerializable
{
    /**
     * @var list<BreadcrumbItemDTO>
     */
    private array $items;

    /**
     * Keeps the given order. The last breadcrumb is the one with the highest position, and only it may omit its URL.
     *
     * @param array<mixed> $items BreadcrumbItemDTO objects
     * @throws SeoInvalidArgumentException When there are no items, an item is not a BreadcrumbItemDTO, a position is used twice, or another breadcrumb has no URL.
     */
    public function __construct(array $items)
    {
        if ($items === []) {
            throw SeoInvalidArgumentException::emptyField('items');
        }

        $validItems = [];
        foreach ($items as $item) {
            if (!$item instanceof BreadcrumbItemDTO) {
                throw SeoInvalidArgumentException::emptyField('items');
            }
            $validItems[] = $item;
        }

        $positions = array_map(static fn(BreadcrumbItemDTO $item): int => $item->position, $validItems);
        if (count(array_unique($positions)) !== count($positions)) {
            throw SeoInvalidArgumentException::invalidValue('items', 'Each breadcrumb must have its own position.');
        }

        $lastPosition = max($positions);
        foreach ($validItems as $item) {
            if ($item->url === null && $item->position !== $lastPosition) {
                throw SeoInvalidArgumentException::invalidValue('items', 'Only the last breadcrumb may omit its URL.');
            }
        }

        $this->items = $validItems;
    }

    /**
     * @return \ArrayIterator<int, BreadcrumbItemDTO>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(
                static fn(BreadcrumbItemDTO $item): array => $item->jsonSerialize(),
                $this->items,
            ),
        ];
    }
}
