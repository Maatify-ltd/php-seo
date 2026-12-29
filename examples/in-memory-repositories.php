<?php

declare(strict_types=1);

/*
 * The storage of the examples that need no database. It keeps the records in an array and follows the rules of the PDO
 * repositories. Your application uses PdoRedirectRepository and PdoSeoOverrideRepository instead.
 */

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;

final class InMemoryRedirectRepository implements RedirectRepositoryInterface
{
    /** @var array<int, RedirectDTO> */
    private array $records = [];

    private int $lastId = 0;

    public function create(CreateRedirectCommand $command): int
    {
        $id = null;
        foreach ($this->records as $record) {
            if ([$record->entityType, $record->languageId, $record->requestedSlug] === [$command->entityType, $command->languageId, $command->requestedSlug]) {
                if ($record->deletedAt === null) {
                    throw SeoCodeAlreadyExistsException::forUniqueKey($command->entityType . ':' . $command->languageId . ':' . $command->requestedSlug);
                }
                $id = $record->id;
            }
        }
        $id ??= ++$this->lastId;
        $this->records[$id] = new RedirectDTO(
            $id,
            $command->entityType,
            $command->languageId,
            $command->requestedSlug,
            $command->targetEntityType,
            $command->targetEntityId,
            $command->httpStatus,
            '2026-09-14T12:00:00+00:00',
            null,
        );

        return $id;
    }

    public function update(UpdateRedirectCommand $command): bool
    {
        $record = $this->records[$command->id] ?? null;
        if ($record === null || $record->deletedAt !== null) {
            return false;
        }
        $this->records[$record->id] = new RedirectDTO(
            $record->id,
            $record->entityType,
            $record->languageId,
            $record->requestedSlug,
            $command->targetEntityType,
            $command->targetEntityId,
            $command->httpStatus,
            $record->createdAt,
            null,
        );

        return true;
    }

    public function findById(int $id): ?RedirectDTO
    {
        return $this->records[$id] ?? null;
    }

    public function findActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): ?RedirectDTO
    {
        foreach ($this->records as $record) {
            if ($record->deletedAt === null
                && [$record->entityType, $record->languageId, $record->requestedSlug] === [$entityType, $languageId, $requestedSlug]
            ) {
                return $record;
            }
        }

        return null;
    }

    public function softDelete(int $id): bool
    {
        $record = $this->records[$id] ?? null;
        if ($record === null || $record->deletedAt !== null) {
            return false;
        }
        $this->records[$id] = new RedirectDTO(
            $record->id,
            $record->entityType,
            $record->languageId,
            $record->requestedSlug,
            $record->targetEntityType,
            $record->targetEntityId,
            $record->httpStatus,
            $record->createdAt,
            '2026-09-14T12:05:00+00:00',
        );

        return true;
    }

    public function hardDelete(int $id): bool
    {
        $exists = isset($this->records[$id]);
        unset($this->records[$id]);

        return $exists;
    }
}

final class InMemorySeoOverrideRepository implements SeoOverrideRepositoryInterface
{
    /** @var array<int, SeoOverrideDTO> */
    private array $records = [];

    private int $lastId = 0;

    public function create(CreateSeoOverrideCommand $command): int
    {
        $existing = $this->findByEntity($command->entityType, $command->entityId, $command->languageId, true)[0] ?? null;
        if ($existing !== null && $existing->deletedAt === null) {
            throw SeoCodeAlreadyExistsException::forUniqueKey($command->entityType . ':' . $command->entityId . ':' . $command->languageId);
        }
        $id = $existing->id ?? ++$this->lastId;
        $this->records[$id] = new SeoOverrideDTO(
            id: $id,
            entityType: $command->entityType,
            entityId: $command->entityId,
            languageId: $command->languageId,
            metaTitle: $command->metaTitle,
            metaDescription: $command->metaDescription,
            createdAt: '2026-09-08T12:00:00+00:00',
            updatedAt: '2026-09-08T12:00:00+00:00',
            deletedAt: null,
        );

        return $id;
    }

    public function update(UpdateSeoOverrideCommand $command): bool
    {
        $record = $this->records[$command->id] ?? null;
        if ($record === null || $record->deletedAt !== null) {
            return false;
        }
        $this->records[$record->id] = new SeoOverrideDTO(
            id: $record->id,
            entityType: $record->entityType,
            entityId: $record->entityId,
            languageId: $record->languageId,
            metaTitle: $command->metaTitle,
            metaDescription: $command->metaDescription,
            createdAt: $record->createdAt,
            updatedAt: '2026-09-08T12:05:00+00:00',
            deletedAt: null,
        );

        return true;
    }

    public function findById(int $id): ?SeoOverrideDTO
    {
        return $this->records[$id] ?? null;
    }

    public function findActiveForEntity(string $entityType, string $entityId, int $languageId): ?SeoOverrideDTO
    {
        return $this->findByEntity($entityType, $entityId, $languageId)[0] ?? null;
    }

    /** @return list<SeoOverrideDTO> */
    public function findByEntity(string $entityType, string $entityId, ?int $languageId = null, bool $includeDeleted = false): array
    {
        // The newest ID comes first.
        return array_values(array_filter(
            array_reverse($this->records, true),
            static fn(SeoOverrideDTO $record): bool => $record->entityType === $entityType
                && $record->entityId === $entityId
                && ($languageId === null || $record->languageId === $languageId)
                && ($includeDeleted || $record->deletedAt === null),
        ));
    }

    public function softDelete(int $id): bool
    {
        $record = $this->records[$id] ?? null;
        if ($record === null || $record->deletedAt !== null) {
            return false;
        }
        $this->records[$id] = new SeoOverrideDTO(
            id: $record->id,
            entityType: $record->entityType,
            entityId: $record->entityId,
            languageId: $record->languageId,
            metaTitle: $record->metaTitle,
            metaDescription: $record->metaDescription,
            createdAt: $record->createdAt,
            updatedAt: $record->updatedAt,
            deletedAt: '2026-09-08T12:10:00+00:00',
        );

        return true;
    }

    public function hardDelete(int $id): bool
    {
        $exists = isset($this->records[$id]);
        unset($this->records[$id]);

        return $exists;
    }
}
