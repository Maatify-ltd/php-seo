<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Command;

use Maatify\Seo\Common\Service\FieldLength;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The data of a new redirect. Status 410 means that the page is gone and has no target. */
final readonly class CreateRedirectCommand
{
    /** Without spaces at its ends, because RedirectManagerService looks for the slug without them. */
    public string $requestedSlug;

    public function __construct(
        public string $entityType,
        public int $languageId,
        string $requestedSlug,
        public ?string $targetEntityType,
        public ?string $targetEntityId,
        public int $httpStatus = 301,
    ) {
        if (trim($this->entityType) === '') {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        if ($this->languageId < 1) {
            throw SeoInvalidArgumentException::invalidId('languageId');
        }
        $this->requestedSlug = trim($requestedSlug);
        if ($this->requestedSlug === '') {
            throw SeoInvalidArgumentException::emptyField('requestedSlug');
        }
        if (!in_array($this->httpStatus, [301, 302, 307, 410], true)) {
            throw SeoInvalidArgumentException::invalidHttpStatus($this->httpStatus);
        }
        if ($this->httpStatus !== 410) {
            if ($this->targetEntityType === null || trim($this->targetEntityType) === '') {
                throw SeoInvalidArgumentException::missingRedirectTarget('targetEntityType', $this->httpStatus);
            }
            if ($this->targetEntityId === null || trim($this->targetEntityId) === '') {
                throw SeoInvalidArgumentException::missingRedirectTarget('targetEntityId', $this->httpStatus);
            }
        }

        FieldLength::requireAtMost($this->entityType, 50, 'entityType');
        FieldLength::requireAtMost($this->requestedSlug, 255, 'requestedSlug');
        FieldLength::requireAtMost($this->targetEntityType, 50, 'targetEntityType');
        FieldLength::requireAtMost($this->targetEntityId, 36, 'targetEntityId');
    }
}
