<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Service;

use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;

/** Creates, updates, and deletes SEO overrides. SeoNotFoundException means that there is no record to change. */
final readonly class SeoOverrideCommandService
{
    public function __construct(private SeoOverrideRepositoryInterface $repository) {}

    /**
     * Saves an override and returns its ID. The identity of a soft-deleted override is used again, with the same ID.
     *
     * @throws SeoCodeAlreadyExistsException When an active override has the same entity type, entity ID, and language.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When the database returns no valid ID for the new row.
     */
    public function create(CreateSeoOverrideCommand $command): int
    {
        return $this->repository->create($command);
    }

    /** Replaces the title and the description. The entity and language stay. Throws SeoNotFoundException when no active row has this ID. */
    public function update(UpdateSeoOverrideCommand $command): void
    {
        if (! $this->repository->update($command)) {
            throw SeoNotFoundException::withId($command->id);
        }
    }

    /** Hides the override but keeps its row. Throws SeoNotFoundException when no active row has this ID. */
    public function softDelete(int $id): void
    {
        if (! $this->repository->softDelete($id)) {
            throw SeoNotFoundException::withId($id);
        }
    }

    /** Removes the row, active or soft-deleted. Throws SeoNotFoundException when there is no such row. */
    public function hardDelete(int $id): void
    {
        if (! $this->repository->hardDelete($id)) {
            throw SeoNotFoundException::withId($id);
        }
    }
}
