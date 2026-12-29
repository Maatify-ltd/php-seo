<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Service;

use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;

/** Reads SEO overrides by ID or by entity and language. */
final readonly class SeoOverrideQueryService
{
    public function __construct(private SeoOverrideRepositoryInterface $repository) {}

    /**
     * Finds a soft-deleted override too. Throws SeoNotFoundException when there is none, and SeoPersistenceException when a
     * stored row has a missing or wrong value.
     */
    public function getById(int $id): SeoOverrideDTO
    {
        $override = $this->repository->findById($id);
        if ($override === null) {
            throw SeoNotFoundException::withId($id);
        }
        return $override;
    }

    /**
     * Finds the override of one entity in one language. Throws SeoNotFoundException when there is no active one, and
     * SeoPersistenceException when a stored row has a missing or wrong value.
     */
    public function getActiveForEntity(string $entityType, string $entityId, int $languageId): SeoOverrideDTO
    {
        $override = $this->repository->findActiveForEntity($entityType, $entityId, $languageId);
        if ($override === null) {
            throw SeoNotFoundException::withCode($entityType . ':' . $entityId . ':' . (string) $languageId);
        }
        return $override;
    }

    /**
     * Returns the overrides of one entity, the newest ID first. There is at most one for each language.
     * Null for the language gives every language. Soft-deleted overrides come only with $includeDeleted.
     * Throws SeoPersistenceException when a stored row has a missing or wrong value.
     *
     * @return list<SeoOverrideDTO>
     */
    public function listByEntity(string $entityType, string $entityId, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return $this->repository->findByEntity($entityType, $entityId, $languageId, $includeDeleted);
    }
}
