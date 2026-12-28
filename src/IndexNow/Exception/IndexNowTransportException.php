<?php

declare(strict_types=1);

namespace Maatify\Seo\IndexNow\Exception;

use Maatify\Exceptions\Contracts\ErrorCategoryInterface;
use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCategoryEnum;
use Maatify\Exceptions\Enum\ErrorCodeEnum;

/**
 * The search engine returned a status outside 2xx. `isRetryable()` is true only for status 429 and 503.
 *
 * The package does not wrap an exception that your transport throws.
 */
final class IndexNowTransportException extends IndexNowException
{
    /** @param array<string, mixed> $meta */
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        ?\Throwable $previous = null,
        array $meta = [],
    ) {
        parent::__construct($message, 0, $previous, meta: $meta);
    }

    public static function forHttpStatus(int $httpStatus): self
    {
        // The meaning that the IndexNow documentation gives to each status.
        $reason = match ($httpStatus) {
            400 => ': the format is invalid',
            403 => ': the key is not valid, for example because its file was not found',
            422 => ': a URL does not belong to the host, or the key does not match the protocol',
            429 => ': too many requests',
            default => '',
        };

        return new self(
            "IndexNow request failed with HTTP status [{$httpStatus}]{$reason}.",
            $httpStatus,
            meta: ['provider_http_status' => $httpStatus],
        );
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

    /** The provider rejects 429 and 503 requests temporarily. The Host decides whether and when to retry. */
    protected function defaultIsRetryable(): bool
    {
        return $this->httpStatus === 429 || $this->httpStatus === 503;
    }
}
