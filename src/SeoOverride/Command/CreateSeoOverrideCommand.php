<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Command;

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
        if (trim($this->entityType) === '') {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        if (trim($this->entityId) === '') {
            throw SeoInvalidArgumentException::emptyField('entityId');
        }
        if ($this->languageId < 1) {
            throw SeoInvalidArgumentException::invalidId('languageId');
        }
    }
}
