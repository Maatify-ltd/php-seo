<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Service;

use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;

/** Creates, updates, and deletes redirects. SeoNotFoundException means that there is no record to change. */
final readonly class RedirectCommandService
{
    public function __construct(private RedirectRepositoryInterface $repository) {}

    /**
     * Saves a redirect and returns its ID. The identity of a soft-deleted redirect is used again, with the same ID.
     *
     * @throws SeoCodeAlreadyExistsException When an active redirect has the same entity type, language, and slug.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When the database returns no valid ID for the new row.
     */
    public function create(CreateRedirectCommand $command): int
    {
        return $this->repository->create($command);
    }

    /** Replaces the target and the status. The entity type, language, and slug stay. Throws SeoNotFoundException when no active row has this ID. */
    public function update(UpdateRedirectCommand $command): void
    {
        if (! $this->repository->update($command)) {
            throw SeoNotFoundException::withId($command->id);
        }
    }

    /** Hides the redirect but keeps its row. Throws SeoNotFoundException when no active row has this ID. */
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
