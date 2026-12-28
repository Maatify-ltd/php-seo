<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\Exception;

use Maatify\Exceptions\Contracts\ErrorCategoryInterface;
use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCategoryEnum;
use Maatify\Exceptions\Enum\ErrorCodeEnum;

/**
 * Bing returned a status outside 2xx. `isRetryable()` is true for status 429 and 503, and when Bing says that there
 * were too many requests.
 *
 * The package does not wrap an exception that your transport throws.
 */
final class BingWebmasterTransportException extends BingWebmasterException
{
    /** The names that Microsoft gives to the error codes. The text in the response can hold other data, so it is left out. */
    private const ERROR_CODES = [
        1 => 'InternalError',
        2 => 'UnknownError',
        3 => 'InvalidApiKey',
        4 => 'ThrottleUser',
        5 => 'ThrottleHost',
        6 => 'UserBlocked',
        7 => 'InvalidUrl',
        8 => 'InvalidParameter',
        9 => 'TooManySites',
        10 => 'UserNotFound',
        11 => 'NotFound',
        12 => 'AlreadyExists',
        13 => 'NotAllowed',
        14 => 'NotAuthorized',
        15 => 'UnexpectedState',
        16 => 'Deprecated',
    ];

    /** @param array<string, mixed> $meta */
    public function __construct(
        string $message,
        public readonly ?int $httpStatus = null,
        ?\Throwable $previous = null,
        array $meta = [],
    ) {
        parent::__construct($message, 0, $previous, meta: $meta);
    }

    /** @param array<string, mixed> $decodedBody the failed response, used for the error code in the message and getMeta() */
    public static function forHttpStatus(int $httpStatus, array $decodedBody = []): self
    {
        $meta = ['provider_http_status' => $httpStatus];
        $code = $decodedBody['ErrorCode'] ?? null;
        $reason = is_int($code) ? (self::ERROR_CODES[$code] ?? null) : null;
        if (is_int($code)) {
            $meta['provider_error_code'] = $code;
        }
        if ($reason !== null) {
            $meta['provider_reason'] = $reason;
        }

        return new self(
            "Bing Webmaster request failed with HTTP status [{$httpStatus}]" . ($reason === null ? '.' : ": {$reason}."),
            $httpStatus,
            meta: $meta,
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

    /** Codes 4 and 5 mean too many requests of the user or the site. The Host decides whether and when to retry. */
    protected function defaultIsRetryable(): bool
    {
        return in_array($this->httpStatus, [429, 503], true) || in_array($this->getMeta()['provider_error_code'] ?? null, [4, 5], true);
    }
}
