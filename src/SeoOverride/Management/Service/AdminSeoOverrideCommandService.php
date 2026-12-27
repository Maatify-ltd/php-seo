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

    public function create(AdminCreateSeoOverrideCommand $command): int
    {
        return $this->commandService->create(new CreateSeoOverrideCommand($command->entityType, $command->entityId, $command->languageId, $command->metaTitle, $command->metaDescription));
    }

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
