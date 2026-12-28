<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\Exception;

use Maatify\Exceptions\Contracts\ErrorCategoryInterface;
use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCategoryEnum;
use Maatify\Exceptions\Enum\ErrorCodeEnum;

/** The Bing response lacks a required field or has a wrong type. The message names the path. */
final class BingWebmasterMalformedResponseException extends BingWebmasterException
{
    public static function forPath(string $path, string $reason): self
    {
        return new self("Bing Webmaster response field [{$path}] is malformed: {$reason}.");
    }

    protected function defaultErrorCode(): ErrorCodeInterface
    {
        return ErrorCodeEnum::MAATIFY_ERROR;
    }

    protected function defaultCategory(): ErrorCategoryInterface
    {
        return ErrorCategoryEnum::SYSTEM;
    }

    protected function defaultHttpStatus(): int
    {
        return 500;
    }
}
