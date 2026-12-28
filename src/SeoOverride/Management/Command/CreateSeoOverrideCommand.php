<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\FieldLength;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The data of a new SEO override that an admin enters. */
final readonly class CreateSeoOverrideCommand
{
    public function __construct(
        public string $entityType,
        public string $entityId,
        public int $languageId,
        public ?string $metaTitle,
        public ?string $metaDescription,
    ) {
        if (BlankText::isBlank($this->entityType)) {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        if (BlankText::isBlank($this->entityId)) {
            throw SeoInvalidArgumentException::emptyField('entityId');
        }
        FieldLength::requireLanguageId($this->languageId, 'languageId');
    }
}
