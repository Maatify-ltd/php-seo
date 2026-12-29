<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\DTO;

use Maatify\Seo\Redirect\DTO\RedirectDTO;

/** A stored redirect for admin pages, with a flag for a soft-deleted record. */
final readonly class AdminRedirectDTO implements \JsonSerializable
{
    /**
     * @param string $createdAt as the database returns it, `YYYY-MM-DD HH:MM:SS` in the time zone of the connection that wrote it
     * @param ?string $deletedAt the same, or null for an active record
     */
    public function __construct(public int $id, public string $entityType, public int $languageId, public string $requestedSlug, public ?string $targetEntityType, public ?string $targetEntityId, public int $httpStatus, public bool $isDeleted, public string $createdAt, public ?string $deletedAt) {}
    public static function fromShared(RedirectDTO $dto): self
    {
        return new self($dto->id, $dto->entityType, $dto->languageId, $dto->requestedSlug, $dto->targetEntityType, $dto->targetEntityId, $dto->httpStatus, $dto->deletedAt !== null, $dto->createdAt, $dto->deletedAt);
    }
    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id,'entity_type' => $this->entityType,'language_id' => $this->languageId,'requested_slug' => $this->requestedSlug,'target_entity_type' => $this->targetEntityType,'target_entity_id' => $this->targetEntityId,'http_status' => $this->httpStatus,'is_deleted' => $this->isDeleted,'created_at' => $this->createdAt,'deleted_at' => $this->deletedAt];
    }
}
