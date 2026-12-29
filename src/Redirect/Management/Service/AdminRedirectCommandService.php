<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Service;

use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\UpdateAdminRedirectCommand;
use Maatify\Seo\Redirect\Service\RedirectCommandService;

/** Creates, updates, and deletes redirects for your admin pages. Your application checks the permissions. */
final readonly class AdminRedirectCommandService
{
    public function __construct(private RedirectCommandService $commandService) {}

    /**
     * Saves status 410 for a page that is gone, and returns the ID. The status and the target of the command are not used, but
     * the command checks them, so pass status 410, which needs no target.
     *
     * @throws \Maatify\Seo\Exception\SeoCodeAlreadyExistsException When an active redirect has the same entity type, language, and slug.
     * @throws \Maatify\Seo\Exception\SeoInvalidArgumentException When a text is too long or not valid UTF-8.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When the database returns no valid ID for the new row.
     */
    public function createGoneRedirect(CreateAdminRedirectCommand $command): int
    {
        return $this->commandService->create(new CreateRedirectCommand($command->entityType, $command->languageId, $command->requestedSlug, null, null, 410));
    }

    /**
     * Creates a redirect with the status of the command: 301, 302, 307, or 410 for a page that is gone. Returns its ID.
     *
     * @throws \Maatify\Seo\Exception\SeoCodeAlreadyExistsException When an active redirect has the same entity type, language, and slug.
     * @throws \Maatify\Seo\Exception\SeoInvalidArgumentException When a text is too long or not valid UTF-8.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When the database returns no valid ID for the new row.
     */
    public function create(CreateAdminRedirectCommand $command): int
    {
        return $this->commandService->create(new CreateRedirectCommand($command->entityType, $command->languageId, $command->requestedSlug, $command->targetEntityType, $command->targetEntityId, $command->httpStatus));
    }

    /**
     * Replaces the target and the status. The entity type, language, and slug stay.
     *
     * @throws \Maatify\Seo\Exception\SeoNotFoundException When no active row has this ID.
     * @throws \Maatify\Seo\Exception\SeoInvalidArgumentException When a text is too long or not valid UTF-8.
     */
    public function update(UpdateAdminRedirectCommand $command): void
    {
        $this->commandService->update(new UpdateRedirectCommand($command->id, $command->targetEntityType, $command->targetEntityId, $command->httpStatus));
    }

    /** Hides the redirect but keeps its row. Throws SeoNotFoundException when no active row has this ID. */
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
