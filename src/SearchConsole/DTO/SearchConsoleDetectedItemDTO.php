<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The items of one rich result type that Google found on the page. */
final readonly class SearchConsoleDetectedItemDTO implements \JsonSerializable
{
    /**
     * @param list<SearchConsoleRichResultItemDTO> $items
     * @throws SeoInvalidArgumentException when an item has another type
     */
    public function __construct(
        public string $richResultType,
        public array $items,
    ) {
        ListItems::requireInstances($items, SearchConsoleRichResultItemDTO::class, 'items');
    }

    /** @return array{rich_result_type: string, items: list<array<string, mixed>>} */
    public function jsonSerialize(): array
    {
        return [
            'rich_result_type' => $this->richResultType,
            'items' => array_map(
                static fn(SearchConsoleRichResultItemDTO $item): array => $item->jsonSerialize(),
                $this->items,
            ),
        ];
    }
}
