<?php

declare(strict_types=1);

namespace Maatify\Seo\Exception;

use Maatify\Exceptions\Exception\Conflict\GenericConflictMaatifyException;

/** An active record with the same unique key exists, for example a redirect for the same slug. */
final class SeoCodeAlreadyExistsException extends GenericConflictMaatifyException implements SeoExceptionInterface
{
    public static function forCode(string $code): self
    {
        return new self("Seo record with code [{$code}] already exists.", SeoErrorCode::CODE_ALREADY_EXISTS);
    }

    /** @param ?\Throwable $previous the error of the database, when there is one */
    public static function forUniqueKey(string $key, ?\Throwable $previous = null): self
    {
        return new self("Seo record with unique key [{$key}] already exists.", SeoErrorCode::CODE_ALREADY_EXISTS, $previous);
    }
}
