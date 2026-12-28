<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\FieldLength;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The title and description of one entity in one language. A null or blank value keeps the page default. */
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

        FieldLength::requireAtMost($this->entityType, 50, 'entityType');
        FieldLength::requireAtMost($this->entityId, 36, 'entityId');
        FieldLength::requireAtMost($this->metaTitle, 255, 'metaTitle');
        FieldLength::requireFitsText($this->metaDescription, 'metaDescription');
    }
}
