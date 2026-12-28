<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\FieldLength;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The data of a new redirect that an admin enters. */
final readonly class CreateAdminRedirectCommand
{
    public function __construct(public string $entityType, public int $languageId, public string $requestedSlug, public ?string $targetEntityType, public ?string $targetEntityId, public int $httpStatus = 301)
    {
        if (BlankText::isBlank($this->entityType)) {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        FieldLength::requireLanguageId($this->languageId, 'languageId');
        if (BlankText::isBlank($this->requestedSlug)) {
            throw SeoInvalidArgumentException::emptyField('requestedSlug');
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
