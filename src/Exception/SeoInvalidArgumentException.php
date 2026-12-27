<?php

declare(strict_types=1);

namespace Maatify\Seo\Exception;

use Maatify\Exceptions\Exception\Validation\InvalidArgumentMaatifyException;

/** An input value is missing or not valid. The message names the field or shows the rejected value. */
final class SeoInvalidArgumentException extends InvalidArgumentMaatifyException implements SeoExceptionInterface
{
    public static function emptyField(string $field): self
    {
        return new self("Field [{$field}] must not be empty.", SeoErrorCode::INVALID_EMPTY_FIELD);
    }

    public static function invalidId(string $field): self
    {
        return new self("Field [{$field}] must be a positive integer >= 1.", SeoErrorCode::INVALID_ID);
    }

    public static function missingVideoUrl(): self
    {
        return new self('Field [contentLoc] must not be empty: a video needs contentLoc, the URL of the video file, or playerLoc, the URL of its player.', SeoErrorCode::INVALID_EMPTY_FIELD);
    }

    /** @param list<int> $accepted */
    public static function invalidHttpStatus(int $status, array $accepted = [301, 302, 307, 410]): self
    {
        return new self("HTTP status [{$status}] is invalid for SEO redirects. Use one of " . implode(', ', $accepted) . '.', SeoErrorCode::INVALID_HTTP_STATUS);
    }

    public static function missingRedirectTarget(string $field, int $status): self
    {
        return new self("Field [{$field}] must not be empty: a redirect with status {$status} needs a target. For a page that is gone, use status 410 without a target.", SeoErrorCode::INVALID_EMPTY_FIELD);
    }

    /** @param string $accepted what the field accepts */
    public static function invalidSchemaEntry(
        string $field,
        string $accepted = 'a non-empty associative JSON-LD schema array, a JsonLdSchemaDTO, or a JSON-LD builder',
    ): self {
        return new self("Field [{$field}] must be {$accepted}.", SeoErrorCode::INVALID_EMPTY_FIELD);
    }

    /** @param string|null $field the field that holds the URL, when the caller knows it */
    public static function invalidUrl(string $url, ?string $reason = null, ?string $field = null): self
    {
        $reason ??= 'an absolute HTTP or HTTPS URL is needed, such as https://example.com/page.';

        return new self(($field === null ? '' : "Field [{$field}]: ") . "URL [{$url}] is invalid: {$reason}", SeoErrorCode::INVALID_URL);
    }

    /** Adds the position of the list entry that holds the invalid value, such as `urls[3]`. */
    public static function inEntry(string $entry, self $exception): self
    {
        $message = $exception->getMessage();
        $message = str_starts_with($message, 'Entry [')
            ? "Entry [{$entry}." . substr($message, strlen('Entry ['))
            : "Entry [{$entry}]: {$message}";

        return new self($message, (int) $exception->getCode(), $exception);
    }

    public static function invalidValue(string $field, string $reason): self
    {
        return new self("Field [{$field}] is invalid: {$reason}", SeoErrorCode::INVALID_VALUE);
    }
}
