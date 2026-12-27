<?php

declare(strict_types=1);

namespace Maatify\Seo\Exception;

use Maatify\Exceptions\Exception\Conflict\GenericConflictMaatifyException;

/** A record with the same unique key exists, for example a redirect for the same slug. A soft-deleted one also counts. */
final class SeoCodeAlreadyExistsException extends GenericConflictMaatifyException implements SeoExceptionInterface
{
    public static function forCode(string $code): self
    {
        return new self("Seo record with code [{$code}] already exists.", SeoErrorCode::CODE_ALREADY_EXISTS);
    }

    public static function forUniqueKey(string $key): self
    {
        return new self("Seo record with unique key [{$key}] already exists.", SeoErrorCode::CODE_ALREADY_EXISTS);
    }
}
