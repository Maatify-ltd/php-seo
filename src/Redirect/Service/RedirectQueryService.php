<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Service;

use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;

/** Reads a redirect by ID or requested slug. AdminRedirectListService has the list. */
final readonly class RedirectQueryService
{
    public function __construct(private RedirectRepositoryInterface $repository) {}

    /**
     * Finds a soft-deleted redirect too. Throws SeoNotFoundException when there is none, and SeoPersistenceException when a
     * stored row has a missing or wrong value.
     */
    public function getById(int $id): RedirectDTO
    {
        $redirect = $this->repository->findById($id);

        if ($redirect === null) {
            throw SeoNotFoundException::withId($id);
        }

        return $redirect;
    }

    /**
     * Finds the slug without spaces at its ends, as CreateRedirectCommand stores it. Throws SeoNotFoundException when no active
     * redirect has it, and SeoPersistenceException when a stored row has a missing or wrong value.
     */
    public function getActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): RedirectDTO
    {
        $requestedSlug = trim($requestedSlug);
        $redirect = $this->repository->findActiveByRequestedSlug($entityType, $languageId, $requestedSlug);

        if ($redirect === null) {
            throw SeoNotFoundException::withCode($entityType . ':' . (string) $languageId . ':' . $requestedSlug);
        }

        return $redirect;
    }
}
