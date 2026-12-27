<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Command;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The request to look up. When you give `requestedPath`, it is used instead of the slug. */
final readonly class ResolveRedirectCommand
{
    public function __construct(
        public string $entityType,
        public int $languageId,
        public string $requestedSlug,
        public ?string $requestedPath = null,
    ) {
        if (trim($this->entityType) === '') {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        if ($this->languageId < 1) {
            throw SeoInvalidArgumentException::invalidId('languageId');
        }
        if (trim($this->requestedSlug) === '') {
            throw SeoInvalidArgumentException::emptyField('requestedSlug');
        }
        if ($this->requestedPath !== null && trim($this->requestedPath) === '') {
            throw SeoInvalidArgumentException::emptyField('requestedPath');
        }
    }
}
