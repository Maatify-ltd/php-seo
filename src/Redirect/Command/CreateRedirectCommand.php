<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\FieldLength;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * The data of a new redirect. Status 410 means that the page is gone, and it needs no target. A target that you pass with it is
 * stored but not used.
 */
final readonly class CreateRedirectCommand
{
    /** Without spaces at its ends, because RedirectManagerService looks for the slug without them. */
    public string $requestedSlug;

    /**
     * The target may be null only for status 410.
     *
     * @param int $httpStatus 301, 302, 307, or 410
     * @throws SeoInvalidArgumentException when a required value is blank, the language ID is not from 1 to 4294967295, the
     *   status is not accepted, or a text is not valid UTF-8 or too long: 50 characters for a type, 255 for the slug, and 36
     *   for the target ID
     */
    public function __construct(
        public string $entityType,
        public int $languageId,
        string $requestedSlug,
        public ?string $targetEntityType,
        public ?string $targetEntityId,
        public int $httpStatus = 301,
    ) {
        if (BlankText::isBlank($this->entityType)) {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        FieldLength::requireLanguageId($this->languageId, 'languageId');
        $this->requestedSlug = trim($requestedSlug);
        if (BlankText::isBlank($this->requestedSlug)) {
            throw SeoInvalidArgumentException::emptyField('requestedSlug');
        }
        if (!in_array($this->httpStatus, [301, 302, 307, 410], true)) {
            throw SeoInvalidArgumentException::invalidHttpStatus($this->httpStatus);
        }
        if ($this->httpStatus !== 410) {
            if ($this->targetEntityType === null || BlankText::isBlank($this->targetEntityType)) {
                throw SeoInvalidArgumentException::missingRedirectTarget('targetEntityType', $this->httpStatus);
            }
            if ($this->targetEntityId === null || BlankText::isBlank($this->targetEntityId)) {
                throw SeoInvalidArgumentException::missingRedirectTarget('targetEntityId', $this->httpStatus);
            }
        }

        FieldLength::requireAtMost($this->entityType, 50, 'entityType');
        FieldLength::requireAtMost($this->requestedSlug, 255, 'requestedSlug');
        FieldLength::requireAtMost($this->targetEntityType, 50, 'targetEntityType');
        FieldLength::requireAtMost($this->targetEntityId, 36, 'targetEntityId');
    }
}
