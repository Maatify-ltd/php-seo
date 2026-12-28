<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Repository;

use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;

/** The storage of SEO overrides. PdoSeoOverrideRepository is the implementation of the package. */
interface SeoOverrideRepositoryInterface
{
    /**
     * Returns the ID. An identity that belongs to a soft-deleted record can be used again, and one that belongs to an
     * active record throws SeoCodeAlreadyExistsException.
     */
    public function create(CreateSeoOverrideCommand $command): int;

    /**
     * Returns true when an active row matched, even if its values were already the same,
     * and false only when no active row has the given ID.
     */
    public function update(UpdateSeoOverrideCommand $command): bool;

    /** Finds a soft-deleted override too. */
    public function findById(int $id): ?SeoOverrideDTO;

    /** Finds the override of one entity in one language. Returns null when there is no active one. */
    public function findActiveForEntity(string $entityType, string $entityId, int $languageId): ?SeoOverrideDTO;

    /**
     * Returns the active overrides of an entity, or all of them with $includeDeleted. Null for the language gives every
     * language. Return the newest ID first.
     *
     * @return list<SeoOverrideDTO>
     */
    public function findByEntity(string $entityType, string $entityId, ?int $languageId = null, bool $includeDeleted = false): array;

    /** Hides the override but keeps its row. Returns false when no active row has this ID. */
    public function softDelete(int $id): bool;

    /** Removes the row, active or soft-deleted. Returns false when there is no such row. */
    public function hardDelete(int $id): bool;
}
