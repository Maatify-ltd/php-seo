<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

use Maatify\Seo\Common\Service\ReadableText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** One issue of the page metadata: its code, severity, message, and field. */
final readonly class SeoValidationIssueDTO implements \JsonSerializable
{
    public const SEVERITY_ERROR = 'error';
    public const SEVERITY_WARNING = 'warning';
    public const SEVERITY_INFO = 'info';

    public string $message;
    public ?string $field;

    /**
     * Text of the page can be in the message and field. When one of them is not valid UTF-8, all its characters outside
     * printable ASCII are percent-encoded, because they would break a JSON report.
     *
     * @throws SeoInvalidArgumentException When the code or message is empty, or the severity is not one of the SEVERITY constants.
     */
    public function __construct(
        public string $code,
        public string $severity,
        string $message,
        ?string $field = null,
    ) {
        $this->message = ReadableText::from($message);
        $this->field = $field === null ? null : ReadableText::from($field);

        if ($this->code === '') {
            throw SeoInvalidArgumentException::emptyField('code');
        }

        if (!in_array($this->severity, [self::SEVERITY_ERROR, self::SEVERITY_WARNING, self::SEVERITY_INFO], true)) {
            throw SeoInvalidArgumentException::invalidValue('severity', 'Expected error, warning, or info.');
        }

        if ($this->message === '') {
            throw SeoInvalidArgumentException::emptyField('message');
        }
    }

    /**
     * @return array{code: string, severity: string, message: string, field: string|null}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @return array{code: string, severity: string, message: string, field: string|null}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'severity' => $this->severity,
            'message' => $this->message,
            'field' => $this->field,
        ];
    }
}
