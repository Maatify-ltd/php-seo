<?php

declare(strict_types=1);

namespace Maatify\Seo\Exception;

use Maatify\Exceptions\Exception\NotFound\ResourceNotFoundMaatifyException;

/** No matching record exists. A soft-deleted record counts as missing when an active one is required. */
final class SeoNotFoundException extends ResourceNotFoundMaatifyException implements SeoExceptionInterface
{
    public static function withId(int|string $id): self
    {
        return new self("Seo record with id [{$id}] not found.", SeoErrorCode::NOT_FOUND_BY_ID);
    }

    public static function withCode(string $code): self
    {
        return new self("Seo record with code [{$code}] not found.", SeoErrorCode::NOT_FOUND_BY_CODE);
    }
}
