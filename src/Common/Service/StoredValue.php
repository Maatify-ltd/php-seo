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

    /** SQLSTATE 23000 alone is not enough, because every broken constraint has it. */
    public static function isDuplicateKey(PDOException $exception): bool
    {
        return ($exception->errorInfo[1] ?? null) === self::DUPLICATE_KEY;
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
        return self::toId($row[$column] ?? null) ?? throw SeoPersistenceException::malformedColumn($table, $column);
    }

    /**
     * @param array<string, mixed> $row
     * @throws SeoPersistenceException
     */
    public static function text(array $row, string $column, string $table): string
    {
        return self::nullableText($row, $column, $table) ?? throw SeoPersistenceException::malformedColumn($table, $column);
    }

    /**
     * Returns null for a stored NULL. A column that the row does not have throws.
     *
     * @param array<string, mixed> $row
     * @throws SeoPersistenceException
     */
    public static function nullableText(array $row, string $column, string $table): ?string
    {
        $value = array_key_exists($column, $row) ? $row[$column] : false;
        if ($value !== null && !is_string($value) && !is_int($value)) {
            throw SeoPersistenceException::malformedColumn($table, $column);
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
