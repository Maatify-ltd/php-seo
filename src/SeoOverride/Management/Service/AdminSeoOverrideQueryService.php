<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Service;

use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\SeoOverride\Management\DTO\AdminSeoOverrideDTO;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;

/** Reads SEO overrides for your admin pages. `getById()` also returns a soft-deleted record; the list does so on request. */
final readonly class AdminSeoOverrideQueryService
{
    public function __construct(private SeoOverrideQueryService $queryService) {}

    /**
     * Finds a soft-deleted override too. Throws SeoNotFoundException when there is none, and SeoPersistenceException when a
     * stored row has a missing or wrong value.
     */
    public function getById(int $id): AdminSeoOverrideDTO
    {
        return AdminSeoOverrideDTO::fromShared($this->queryService->getById($id));
    }

    /**
     * Finds the override of one entity in one language. Throws SeoNotFoundException when there is no active one, and
     * SeoPersistenceException when a stored row has a missing or wrong value.
     */
    public function getActiveForEntity(string $entityType, string $entityId, int $languageId): AdminSeoOverrideDTO
    {
        return AdminSeoOverrideDTO::fromShared($this->queryService->getActiveForEntity($entityType, $entityId, $languageId));
    }

    /**
     * Returns the overrides of one entity, the newest ID first. There is at most one for each language.
     * Null for the language gives every language. Soft-deleted overrides come only with $includeDeleted.
     * Throws SeoPersistenceException when a stored row has a missing or wrong value.
     *
     * @return list<AdminSeoOverrideDTO>
     */
    public function listByEntity(string $entityType, string $entityId, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return array_map(static fn(SeoOverrideDTO $dto): AdminSeoOverrideDTO => AdminSeoOverrideDTO::fromShared($dto), $this->queryService->listByEntity($entityType, $entityId, $languageId, $includeDeleted));
    }
}
