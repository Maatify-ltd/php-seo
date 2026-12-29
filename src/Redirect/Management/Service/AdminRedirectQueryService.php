<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Service;

use Maatify\Seo\Redirect\Management\DTO\AdminRedirectDTO;
use Maatify\Seo\Redirect\Service\RedirectQueryService;

/** Reads one redirect for your admin pages. `getById()` also returns a soft-deleted record. AdminRedirectListService has the list. */
final readonly class AdminRedirectQueryService
{
    public function __construct(private RedirectQueryService $queryService) {}

    /**
     * Finds a soft-deleted redirect too. Throws SeoNotFoundException when there is none, and SeoPersistenceException when a
     * stored row has a missing or wrong value.
     */
    public function getById(int $id): AdminRedirectDTO
    {
        return AdminRedirectDTO::fromShared($this->queryService->getById($id));
    }

    /**
     * Finds the slug without spaces at its ends. Throws SeoNotFoundException when no active redirect has it, and
     * SeoPersistenceException when a stored row has a missing or wrong value.
     */
    public function getActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): AdminRedirectDTO
    {
        return AdminRedirectDTO::fromShared($this->queryService->getActiveByRequestedSlug($entityType, $languageId, $requestedSlug));
    }
}
