<?php

declare(strict_types=1);

namespace Maatify\Seo\Exception;

use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCodeEnum;
use Maatify\Exceptions\Exception\System\SystemMaatifyException;

/** The database returned a value that no record of the package can have. The message names a table, so it is not safe to show to users. */
final class SeoPersistenceException extends SystemMaatifyException implements SeoExceptionInterface
{
    /**
     * The value itself is not in the message, because it can be data of your users.
     *
     * @param ?int $id the ID of the row, or null when it is not known
     */
    public static function malformedColumn(string $table, string $column, ?int $id = null): self
    {
        $row = $id === null ? 'a row' : "row [{$id}]";

        return new self("The column [{$column}] of {$row} of [{$table}] is missing or holds a wrong value.", SeoErrorCode::INVALID_STORED_VALUE);
    }

    public static function missingInsertedId(string $table): self
    {
        return new self("The database returned no valid ID for the new row of [{$table}].", SeoErrorCode::INVALID_STORED_VALUE);
    }

    protected function defaultErrorCode(): ErrorCodeInterface
    {
        return ErrorCodeEnum::MAATIFY_ERROR;
    }
}
