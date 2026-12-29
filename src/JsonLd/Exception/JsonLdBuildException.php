<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Exception;

use Maatify\Exceptions\Contracts\ErrorCodeInterface;
use Maatify\Exceptions\Enum\ErrorCodeEnum;
use Maatify\Exceptions\Exception\System\SystemMaatifyException;
use Maatify\Seo\Common\Service\JsonDepth;
use Maatify\Seo\Exception\SeoExceptionInterface;

/** A JSON-LD schema cannot be built or encoded, for example because it contains itself or has too many levels. */
final class JsonLdBuildException extends SystemMaatifyException implements SeoExceptionInterface
{
    public static function encodingFailed(\JsonException $exception): self
    {
        $reason = $exception->getCode() === JSON_ERROR_UTF8
            ? 'a text is not valid UTF-8. To shorten a text, use mb_substr(), because substr() can cut a character in half.'
            : $exception->getMessage();

        return new self(
            'JSON-LD schema encoding failed: ' . $reason,
            $exception->getCode(),
            $exception,
        );
    }

    /** Also for a schema with too many levels, because a cycle through a PHP reference cannot be told apart from one. */
    public static function schemaContainsItself(): self
    {
        return new self('A JSON-LD schema cannot contain itself, or have more than ' . JsonDepth::MAX_LEVELS . ' levels. To point back to a node, use {"@id": "..."}.');
    }

    protected function defaultErrorCode(): ErrorCodeInterface
    {
        return ErrorCodeEnum::MAATIFY_ERROR;
    }
}
