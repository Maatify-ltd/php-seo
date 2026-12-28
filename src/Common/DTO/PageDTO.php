<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\DTO;

/**
 * One page of a list.
 *
 * @template T of object
 */
final readonly class PageDTO implements \JsonSerializable
{
    /**
     * @param list<T> $items
     * @param int $total the records before the filters of the request, but without the soft-deleted ones when they are left out
     * @param int $filtered the records that match the filters; the pages divide these
     * @param int $totalPages 0 when no record matches
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $total,
        public int $filtered,
        public int $totalPages,
        public bool $hasNext,
        public bool $hasPrevious,
    ) {}

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'items' => $this->items,
            'page' => $this->page,
            'per_page' => $this->perPage,
            'total' => $this->total,
            'filtered' => $this->filtered,
            'total_pages' => $this->totalPages,
            'has_next' => $this->hasNext,
            'has_previous' => $this->hasPrevious,
        ];
    }
}
