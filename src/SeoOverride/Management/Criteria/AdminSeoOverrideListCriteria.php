<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Criteria;

/** The filters, the page, and the order of a list of SEO overrides. Null leaves a filter out. */
final readonly class AdminSeoOverrideListCriteria
{
    /**
     * @param ?string $search a part of the title or the description, in upper or lower case
     * @param int $page from 1; a number above the last page gives the first page
     * @param ?int $perPage at most 200; null is 50
     * @param ?string $sortBy `id`, `created_at`, `updated_at`, `entity_id`; another value gives `id`
     * @param ?string $sortDirection `ASC` or `DESC`; another value gives `DESC`
     */
    public function __construct(
        public ?string $entityType = null,
        public ?string $entityId = null,
        public ?int $languageId = null,
        public ?string $search = null,
        public bool $includeDeleted = false,
        public int $page = 1,
        public ?int $perPage = null,
        public ?string $sortBy = null,
        public ?string $sortDirection = null,
    ) {}
}
