<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Service;

use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Command\CreateSeoOverrideCommand as AdminCreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Command\UpdateSeoOverrideCommand as AdminUpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Service\SeoOverrideCommandService;

/** Creates, updates, and deletes SEO overrides for your admin pages. Your application checks the permissions. */
final readonly class AdminSeoOverrideCommandService
{
    public function __construct(private SeoOverrideCommandService $commandService) {}

    /**
     * Saves an override and returns its ID. The identity of a soft-deleted override is used again, with the same ID.
     *
     * @throws \Maatify\Seo\Exception\SeoCodeAlreadyExistsException When an active override has the same entity type, entity ID, and language.
     * @throws \Maatify\Seo\Exception\SeoInvalidArgumentException When a text is too long or not valid UTF-8.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When the database returns no valid ID for the new row.
     */
    public function create(AdminCreateSeoOverrideCommand $command): int
    {
        return $this->commandService->create(new CreateSeoOverrideCommand($command->entityType, $command->entityId, $command->languageId, $command->metaTitle, $command->metaDescription));
    }

    /**
     * Replaces the title and the description. The entity and language stay.
     *
     * @throws \Maatify\Seo\Exception\SeoNotFoundException When no active row has this ID.
     * @throws \Maatify\Seo\Exception\SeoInvalidArgumentException When a text is too long or not valid UTF-8.
     */
    public function update(AdminUpdateSeoOverrideCommand $command): void
    {
        $this->commandService->update(new UpdateSeoOverrideCommand($command->id, $command->metaTitle, $command->metaDescription));
    }

    /** Hides the override but keeps its row. Throws SeoNotFoundException when no active row has this ID. */
    public function softDelete(int $id): void
    {
        $this->commandService->softDelete($id);
    }

    /** Removes the row, active or soft-deleted. Throws SeoNotFoundException when there is no such row. */
    public function hardDelete(int $id): void
    {
        $this->commandService->hardDelete($id);
    }
}
