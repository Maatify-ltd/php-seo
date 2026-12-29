<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoPersistenceException;
use PDOException;

/**
 * Reads the values that the database returns. A value that a record needs, and that is missing or malformed, throws.
 *
 * @internal
 */
final class StoredValue
{
    /** The error of MySQL and MariaDB for a value that a unique key already holds. */
    private const DUPLICATE_KEY = 1062;

    /** The largest value of the ID columns, INT UNSIGNED. */
    private const MAX_ID = 4_294_967_295;

    /**
     * SQLSTATE 23000 alone is not enough, because every broken constraint has it. An ID that is there twice, for example when
     * the IDs of the table are used up, is not a duplicate of the record.
     */
    public static function isDuplicateRecord(PDOException $exception): bool
    {
        $message = $exception->errorInfo[2] ?? null;

        return ($exception->errorInfo[1] ?? null) === self::DUPLICATE_KEY && !(is_string($message) && preg_match('/[\'."`]PRIMARY[\'"`]*\z/', $message) === 1);
    }

    /** @throws SeoPersistenceException when the ID is not a number that the ID column can hold */
    public static function insertedId(string|false $id, string $table): int
    {
        return self::toId($id) ?? throw SeoPersistenceException::missingInsertedId($table);
    }

    /**
     * Reads an ID, which is never below 1.
     *
     * @param array<string, mixed> $row
     * @throws SeoPersistenceException
     */
    public static function id(array $row, string $column, string $table): int
    {
        return self::toId($row[$column] ?? null) ?? throw SeoPersistenceException::malformedColumn($table, $column, self::toId($row['id'] ?? null));
    }

    /**
     * Reads a text that cannot be NULL. An integer is returned as text.
     *
     * @param array<string, mixed> $row
     * @throws SeoPersistenceException when the column is missing, NULL, or holds a wrong value
     */
    public static function text(array $row, string $column, string $table): string
    {
        return self::nullableText($row, $column, $table) ?? throw SeoPersistenceException::malformedColumn($table, $column, self::toId($row['id'] ?? null));
    }

    /**
     * Returns null for a stored NULL, and an integer as text. A column that the row does not have, or a value of another type,
     * throws.
     *
     * @param array<string, mixed> $row
     * @throws SeoPersistenceException
     */
    public static function nullableText(array $row, string $column, string $table): ?string
    {
        $value = array_key_exists($column, $row) ? $row[$column] : false;
        if ($value !== null && !is_string($value) && !is_int($value)) {
            throw SeoPersistenceException::malformedColumn($table, $column, self::toId($row['id'] ?? null));
        }

        return $value === null ? null : (string) $value;
    }

    private static function toId(mixed $value): ?int
    {
        if (!is_int($value) && !(is_string($value) && preg_match('/\A[1-9]\d{0,9}\z/', $value) === 1)) {
            return null;
        }

        return $value >= 1 && $value <= self::MAX_ID ? (int) $value : null;
    }
}
