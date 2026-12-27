<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Command;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The new title and description of an SEO override that an admin edits. */
final readonly class UpdateSeoOverrideCommand
{
    public function __construct(
        public int $id,
        public ?string $metaTitle,
        public ?string $metaDescription,
    ) {
        if ($this->id < 1) {
            throw SeoInvalidArgumentException::invalidId('id');
        }
    }
}
