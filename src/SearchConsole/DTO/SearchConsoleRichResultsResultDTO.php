<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The rich results verdict of the page and the items that Google found. */
final readonly class SearchConsoleRichResultsResultDTO implements \JsonSerializable
{
    /**
     * @param list<SearchConsoleDetectedItemDTO> $detectedItems
     * @throws SeoInvalidArgumentException when a detected item has another type
     */
    public function __construct(
        public string $verdict,
        public array $detectedItems,
    ) {
        ListItems::requireInstances($detectedItems, SearchConsoleDetectedItemDTO::class, 'detectedItems');
    }

    /** @return array{verdict: string, detected_items: list<array<string, mixed>>} */
    public function jsonSerialize(): array
    {
        return [
            'verdict' => $this->verdict,
            'detected_items' => array_map(
                static fn(SearchConsoleDetectedItemDTO $item): array => $item->jsonSerialize(),
                $this->detectedItems,
            ),
        ];
    }
}
