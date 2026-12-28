<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Repository;

use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDTO;

/** The storage of redirects. PdoRedirectRepository is the implementation of the package. */
interface RedirectRepositoryInterface
{
    /**
     * Returns the ID. An identity that belongs to a soft-deleted record can be used again, and one that belongs to an
     * active record throws SeoCodeAlreadyExistsException.
     */
    public function create(CreateRedirectCommand $command): int;

    /**
     * Returns true when an active row matched, even if its values were already the same,
     * and false only when no active row has the given ID.
     */
    public function update(UpdateRedirectCommand $command): bool;

    /** Finds a soft-deleted redirect too. */
    public function findById(int $id): ?RedirectDTO;

    /** Finds the exact slug. Returns null when no active redirect has it. */
    public function findActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): ?RedirectDTO;

    /**
     * Returns the active redirects of an entity type, or all of them with $includeDeleted. Null for the language gives every
     * language. Return the newest ID first.
     *
     * @return list<RedirectDTO>
     */
    public function findByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array;

    /** Hides the redirect but keeps its row. Returns false when no active row has this ID. */
    public function softDelete(int $id): bool;

    /** Removes the row, active or soft-deleted. Returns false when there is no such row. */
    public function hardDelete(int $id): bool;
}
