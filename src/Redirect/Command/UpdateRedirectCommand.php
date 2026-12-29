<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\FieldLength;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The new target and status of an existing redirect. Its requested slug does not change. */
final readonly class UpdateRedirectCommand
{
    /**
     * Null for the target is accepted only with status 410, and it removes the stored target.
     *
     * @param int $httpStatus 301, 302, 307, or 410
     * @throws SeoInvalidArgumentException when the ID is below 1, the status is not accepted, a needed target is blank, or a
     *   target is not valid UTF-8 or too long: 50 characters for the type and 36 for the ID
     */
    public function __construct(
        public int $id,
        public ?string $targetEntityType,
        public ?string $targetEntityId,
        public int $httpStatus,
    ) {
        if ($this->id < 1) {
            throw SeoInvalidArgumentException::invalidId('id');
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

        FieldLength::requireAtMost($this->targetEntityType, 50, 'targetEntityType');
        FieldLength::requireAtMost($this->targetEntityId, 36, 'targetEntityId');
    }
}
