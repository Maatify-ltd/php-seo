<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Repository\Pdo;

use Maatify\Seo\Common\Service\PdoSettings;
use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;
use PDO;

/** Stores redirects in the `maa_seo_redirects` table. The PDO connection must throw exceptions. */
final readonly class PdoRedirectRepository implements RedirectRepositoryInterface
{
    /** @throws \Maatify\Seo\Exception\SeoConfigurationException when the connection does not use PDO::ERRMODE_EXCEPTION, or uses PDO::CASE_UPPER */
    public function __construct(private PDO $pdo)
    {
        PdoSettings::requireSupported($pdo);
    }

    /** Takes the row of a soft-deleted redirect with the same identity, and keeps its ID. */
    public function create(CreateRedirectCommand $command): int
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO maa_seo_redirects (entity_type, language_id, requested_slug, target_entity_type, target_entity_id, http_status) VALUES (:entity_type, :language_id, :requested_slug, :target_entity_type, :target_entity_id, :http_status)');
            $stmt->bindValue('entity_type', $command->entityType);
            $stmt->bindValue('language_id', $command->languageId, PDO::PARAM_INT);
            $stmt->bindValue('requested_slug', $command->requestedSlug);
            $stmt->bindValue('target_entity_type', $command->targetEntityType);
            $stmt->bindValue('target_entity_id', $command->targetEntityId);
            $stmt->bindValue('http_status', $command->httpStatus, PDO::PARAM_INT);
            $stmt->execute();
        } catch (\PDOException $e) {
            if (str_starts_with((string) $e->getCode(), '23')) {
                $restoredId = $this->replaceSoftDeleted($command);
                if ($restoredId !== null) {
                    return $restoredId;
                }

                throw SeoCodeAlreadyExistsException::forUniqueKey($command->entityType . ':' . (string) $command->languageId . ':' . $command->requestedSlug);
            }
            throw $e;
        }
        return (int) $this->pdo->lastInsertId();
    }

    /** Returns null when no soft-deleted row has the identity, so an active row is never changed. */
    private function replaceSoftDeleted(CreateRedirectCommand $command): ?int
    {
        $stmt = $this->pdo->prepare('UPDATE maa_seo_redirects SET entity_type = :new_entity_type, requested_slug = :new_requested_slug, target_entity_type = :target_entity_type, target_entity_id = :target_entity_id, http_status = :http_status, created_at = CURRENT_TIMESTAMP, deleted_at = NULL WHERE entity_type = :entity_type AND language_id = :language_id AND requested_slug = :requested_slug AND deleted_at IS NOT NULL');
        $stmt->bindValue('new_entity_type', $command->entityType);
        $stmt->bindValue('new_requested_slug', $command->requestedSlug);
        $stmt->bindValue('target_entity_type', $command->targetEntityType);
        $stmt->bindValue('target_entity_id', $command->targetEntityId);
        $stmt->bindValue('http_status', $command->httpStatus, PDO::PARAM_INT);
        $stmt->bindValue('entity_type', $command->entityType);
        $stmt->bindValue('language_id', $command->languageId, PDO::PARAM_INT);
        $stmt->bindValue('requested_slug', $command->requestedSlug);
        $stmt->execute();

        return $stmt->rowCount() === 0 ? null : $this->findActiveByRequestedSlug($command->entityType, $command->languageId, $command->requestedSlug)?->id;
    }

    public function update(UpdateRedirectCommand $command): bool
    {
        $stmt = $this->pdo->prepare('UPDATE maa_seo_redirects SET target_entity_type = :target_entity_type, target_entity_id = :target_entity_id, http_status = :http_status WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue('target_entity_type', $command->targetEntityType);
        $stmt->bindValue('target_entity_id', $command->targetEntityId);
        $stmt->bindValue('http_status', $command->httpStatus, PDO::PARAM_INT);
        $stmt->bindValue('id', $command->id, PDO::PARAM_INT);
        $stmt->execute();
        // No changed row means equal values, or no active row. create() can bring the row back between the two statements,
        // so the update runs again when the row is there.
        return $stmt->rowCount() > 0 || ($this->activeRowExists($command->id) && $stmt->execute());
    }

    /**
     * MySQL reports zero affected rows when an update leaves an existing row unchanged.
     * The locking read sees current data even inside a Host transaction with an older snapshot.
     */
    private function activeRowExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT id FROM maa_seo_redirects WHERE id = :id AND deleted_at IS NULL FOR UPDATE');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    public function findById(int $id): ?RedirectDTO
    {
        $stmt = $this->pdo->prepare('SELECT * FROM maa_seo_redirects WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : self::hydrate($row);
    }

    public function findActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): ?RedirectDTO
    {
        $stmt = $this->pdo->prepare('SELECT * FROM maa_seo_redirects WHERE entity_type = :entity_type AND language_id = :language_id AND requested_slug = :requested_slug AND deleted_at IS NULL LIMIT 1');
        $stmt->bindValue('entity_type', $entityType);
        $stmt->bindValue('language_id', $languageId, PDO::PARAM_INT);
        $stmt->bindValue('requested_slug', $requestedSlug);
        $stmt->execute();
        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : self::hydrate($row);
    }


    /** @return list<RedirectDTO> */
    public function findByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array
    {
        $sql = 'SELECT * FROM maa_seo_redirects WHERE entity_type = :entity_type';
        if ($languageId !== null) {
            $sql .= ' AND language_id = :language_id';
        }
        if (! $includeDeleted) {
            $sql .= ' AND deleted_at IS NULL';
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('entity_type', $entityType);
        if ($languageId !== null) {
            $stmt->bindValue('language_id', $languageId, PDO::PARAM_INT);
        }
        $stmt->execute();

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $row): RedirectDTO => self::hydrate($row), $rows);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE maa_seo_redirects SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function hardDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM maa_seo_redirects WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /** @param array<string, mixed> $row */
    private static function hydrate(array $row): RedirectDTO
    {
        return new RedirectDTO(self::intValue($row, 'id'), self::stringValue($row, 'entity_type'), self::intValue($row, 'language_id'), self::stringValue($row, 'requested_slug'), self::nullableStringValue($row, 'target_entity_type'), self::nullableStringValue($row, 'target_entity_id'), self::intValue($row, 'http_status'), self::stringValue($row, 'created_at'), self::nullableStringValue($row, 'deleted_at'));
    }

    /** @param array<string, mixed> $row */
    private static function stringValue(array $row, string $key): string
    {
        $value = $row[$key] ?? null;
        return is_string($value) ? $value : (is_int($value) ? (string) $value : '');
    }
    /** @param array<string, mixed> $row */
    private static function nullableStringValue(array $row, string $key): ?string
    {
        $value = $row[$key] ?? null;
        return is_string($value) ? $value : null;
    }
    /** @param array<string, mixed> $row */
    private static function intValue(array $row, string $key): int
    {
        $value = $row[$key] ?? null;
        return is_int($value) ? $value : (is_string($value) && ctype_digit($value) ? (int) $value : 0);
    }
}
