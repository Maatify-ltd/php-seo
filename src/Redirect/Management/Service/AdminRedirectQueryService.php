<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Service;

use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Management\DTO\AdminRedirectDTO;
use Maatify\Seo\Redirect\Service\RedirectQueryService;

/** Reads redirects for your admin pages. `getById()` also returns a soft-deleted record; the list does so on request. */
final readonly class AdminRedirectQueryService
{
    public function __construct(private RedirectQueryService $queryService) {}

    /** Finds a soft-deleted redirect too. Throws SeoNotFoundException when there is none. */
    public function getById(int $id): AdminRedirectDTO
    {
        return AdminRedirectDTO::fromShared($this->queryService->getById($id));
    }

    /** Finds the slug without spaces at its ends. Throws SeoNotFoundException when no active redirect has it. */
    public function getActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): AdminRedirectDTO
    {
        return AdminRedirectDTO::fromShared($this->queryService->getActiveByRequestedSlug($entityType, $languageId, $requestedSlug));
    }

    /**
     * Returns the redirects of one entity type, the newest ID first, without paging.
     * Null for the language gives every language. Soft-deleted redirects come only with $includeDeleted.
     *
     * @return list<AdminRedirectDTO>
     */
    public function listByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return array_map(static fn(RedirectDTO $dto): AdminRedirectDTO => AdminRedirectDTO::fromShared($dto), $this->queryService->listByEntity($entityType, $languageId, $includeDeleted));
    }
}
