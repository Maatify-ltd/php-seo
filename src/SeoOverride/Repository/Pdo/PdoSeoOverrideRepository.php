<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Repository\Pdo;

use Maatify\Seo\Common\Service\PdoSettings;
use Maatify\Seo\Common\Service\StoredValue;
use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;
use PDO;

/** Stores SEO overrides in the `maa_seo_overrides` table. The PDO connection must throw exceptions. */
final readonly class PdoSeoOverrideRepository implements SeoOverrideRepositoryInterface
{
    private const TABLE = 'maa_seo_overrides';

    /** @throws \Maatify\Seo\Exception\SeoConfigurationException when the connection does not use PDO::ERRMODE_EXCEPTION, or uses PDO::CASE_UPPER or PDO::NULL_TO_STRING */
    public function __construct(private PDO $pdo)
    {
        PdoSettings::requireSupported($pdo);
    }

    /**
     * Takes the row of a soft-deleted override with the same identity. It keeps the ID, and replaces the values and the
     * creation time.
     */
    public function create(CreateSeoOverrideCommand $command): int
    {
        try {
            $stmt = $this->pdo->prepare('INSERT INTO maa_seo_overrides (entity_type, entity_id, language_id, meta_title, meta_description) VALUES (:entity_type, :entity_id, :language_id, :meta_title, :meta_description)');
            $stmt->bindValue('entity_type', $command->entityType);
            $stmt->bindValue('entity_id', $command->entityId);
            $stmt->bindValue('language_id', $command->languageId, PDO::PARAM_INT);
            $stmt->bindValue('meta_title', $command->metaTitle);
            $stmt->bindValue('meta_description', $command->metaDescription);
            $stmt->execute();
        } catch (\PDOException $e) {
            if (StoredValue::isDuplicateRecord($e)) {
                $restoredId = $this->replaceSoftDeleted($command);
                if ($restoredId !== null) {
                    return $restoredId;
                }

                throw SeoCodeAlreadyExistsException::forUniqueKey($command->entityType . ':' . $command->entityId . ':' . (string) $command->languageId, $e);
            }
            throw $e;
        }

        return StoredValue::insertedId($this->pdo->lastInsertId(), self::TABLE);
    }

    /** Returns null when no soft-deleted row has the identity, so an active row is never changed. */
    private function replaceSoftDeleted(CreateSeoOverrideCommand $command): ?int
    {
        $stmt = $this->pdo->prepare('UPDATE maa_seo_overrides SET entity_type = :new_entity_type, entity_id = :new_entity_id, meta_title = :meta_title, meta_description = :meta_description, created_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP, deleted_at = NULL WHERE entity_type = :entity_type AND entity_id = :entity_id AND language_id = :language_id AND deleted_at IS NOT NULL');
        // The collation may match another spelling, such as `Abc` for `abc`.
        $stmt->bindValue('new_entity_type', $command->entityType);
        $stmt->bindValue('new_entity_id', $command->entityId);
        $stmt->bindValue('meta_title', $command->metaTitle);
        $stmt->bindValue('meta_description', $command->metaDescription);
        $stmt->bindValue('entity_type', $command->entityType);
        $stmt->bindValue('entity_id', $command->entityId);
        $stmt->bindValue('language_id', $command->languageId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() === 0 ? null : $this->findActiveForEntity($command->entityType, $command->entityId, $command->languageId)?->id;
    }

    public function update(UpdateSeoOverrideCommand $command): bool
    {
        $stmt = $this->pdo->prepare('UPDATE maa_seo_overrides SET meta_title = :meta_title, meta_description = :meta_description WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue('meta_title', $command->metaTitle);
        $stmt->bindValue('meta_description', $command->metaDescription);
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
        $stmt = $this->pdo->prepare('SELECT id FROM maa_seo_overrides WHERE id = :id AND deleted_at IS NULL FOR UPDATE');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchColumn() !== false;
    }

    public function findById(int $id): ?SeoOverrideDTO
    {
        $stmt = $this->pdo->prepare('SELECT * FROM maa_seo_overrides WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : self::fromRow($row);
    }

    public function findActiveForEntity(string $entityType, string $entityId, int $languageId): ?SeoOverrideDTO
    {
        $stmt = $this->pdo->prepare('SELECT * FROM maa_seo_overrides WHERE entity_type = :entity_type AND entity_id = :entity_id AND language_id = :language_id AND deleted_at IS NULL LIMIT 1');
        $stmt->bindValue('entity_type', $entityType);
        $stmt->bindValue('entity_id', $entityId);
        $stmt->bindValue('language_id', $languageId, PDO::PARAM_INT);
        $stmt->execute();
        /** @var array<string, mixed>|false $row */
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : self::fromRow($row);
    }


    /** @return list<SeoOverrideDTO> */
    public function findByEntity(string $entityType, string $entityId, ?int $languageId = null, bool $includeDeleted = false): array
    {
        $sql = 'SELECT * FROM maa_seo_overrides WHERE entity_type = :entity_type AND entity_id = :entity_id';
        if ($languageId !== null) {
            $sql .= ' AND language_id = :language_id';
        }
        if (! $includeDeleted) {
            $sql .= ' AND deleted_at IS NULL';
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue('entity_type', $entityType);
        $stmt->bindValue('entity_id', $entityId);
        if ($languageId !== null) {
            $stmt->bindValue('language_id', $languageId, PDO::PARAM_INT);
        }
        $stmt->execute();

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(static fn(array $row): SeoOverrideDTO => self::fromRow($row), $rows);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE maa_seo_overrides SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function hardDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM maa_seo_overrides WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    /**
     * Turns a row of the table into a DTO. The admin list uses it too.
     *
     * @internal
     * @param array<string, mixed> $row
     * @throws \Maatify\Seo\Exception\SeoPersistenceException when a column is missing or holds a wrong value
     */
    public static function fromRow(array $row): SeoOverrideDTO
    {
        return new SeoOverrideDTO(StoredValue::id($row, 'id', self::TABLE), StoredValue::text($row, 'entity_type', self::TABLE), StoredValue::text($row, 'entity_id', self::TABLE), StoredValue::id($row, 'language_id', self::TABLE), StoredValue::nullableText($row, 'meta_title', self::TABLE), StoredValue::nullableText($row, 'meta_description', self::TABLE), StoredValue::text($row, 'created_at', self::TABLE), StoredValue::text($row, 'updated_at', self::TABLE), StoredValue::nullableText($row, 'deleted_at', self::TABLE));
    }

}
