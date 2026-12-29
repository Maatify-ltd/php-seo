<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Command;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The new title and description of an SEO override that an admin edits. */
final readonly class UpdateSeoOverrideCommand
{
    /**
     * The update replaces both values. With a null or blank one, the page default is used again. To change one value, pass the
     * stored text of the other one too.
     *
     * @throws SeoInvalidArgumentException when the ID is below 1; AdminSeoOverrideCommandService checks the lengths
     */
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
