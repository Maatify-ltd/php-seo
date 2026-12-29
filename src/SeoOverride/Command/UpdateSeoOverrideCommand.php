<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Command;

use Maatify\Seo\Common\Service\FieldLength;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The new title and description of an existing SEO override. */
final readonly class UpdateSeoOverrideCommand
{
    /**
     * The update replaces both values. With a null or blank one, the page default is used again. To change one value, pass the
     * stored text of the other one too.
     *
     * @throws SeoInvalidArgumentException when the ID is below 1, or a text is not valid UTF-8 or too long: 255 characters for
     *   the title and 65535 bytes for the description
     */
    public function __construct(
        public int $id,
        public ?string $metaTitle,
        public ?string $metaDescription,
    ) {
        if ($this->id < 1) {
            throw SeoInvalidArgumentException::invalidId('id');
        }

        FieldLength::requireAtMost($this->metaTitle, 255, 'metaTitle');
        FieldLength::requireFitsText($this->metaDescription, 'metaDescription');
    }
}
