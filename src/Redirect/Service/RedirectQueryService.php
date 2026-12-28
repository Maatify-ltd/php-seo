<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Service;

use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;

/** Reads redirects by ID, entity type, or requested slug. */
final readonly class RedirectQueryService
{
    public function __construct(private RedirectRepositoryInterface $repository) {}

    /** Finds a soft-deleted redirect too. Throws SeoNotFoundException when there is none. */
    public function getById(int $id): RedirectDTO
    {
        $redirect = $this->repository->findById($id);

        if ($redirect === null) {
            throw SeoNotFoundException::withId($id);
        }

        return $redirect;
    }

    /**
     * Returns the redirects of one entity type, the newest ID first, without paging.
     * Null for the language gives every language. Soft-deleted redirects come only with $includeDeleted.
     *
     * @return list<RedirectDTO>
     */
    public function listByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return $this->repository->findByEntity($entityType, $languageId, $includeDeleted);
    }

    /** Finds the slug without spaces at its ends, as CreateRedirectCommand stores it. */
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
