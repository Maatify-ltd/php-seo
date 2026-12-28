<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The new target and status of a redirect that an admin edits. */
final readonly class UpdateAdminRedirectCommand
{
    public function __construct(public int $id, public ?string $targetEntityType, public ?string $targetEntityId, public int $httpStatus)
    {
        if ($this->id < 1) {
            throw SeoInvalidArgumentException::invalidId('id');
        }
        if (!in_array($this->httpStatus, [301, 302, 307, 410], true)) {
            throw SeoInvalidArgumentException::invalidHttpStatus($this->httpStatus);
        }
        if ($this->httpStatus !== 410 && ($this->targetEntityType === null || BlankText::isBlank($this->targetEntityType))) {
            throw SeoInvalidArgumentException::missingRedirectTarget('targetEntityType', $this->httpStatus);
        }
        if ($this->httpStatus !== 410 && ($this->targetEntityId === null || BlankText::isBlank($this->targetEntityId))) {
            throw SeoInvalidArgumentException::missingRedirectTarget('targetEntityId', $this->httpStatus);
        }
    }
}
