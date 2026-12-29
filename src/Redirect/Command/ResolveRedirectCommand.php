<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * The request to look up. A redirect of `requestedPath` wins over a redirect of the slug.
 *
 * Both values come from a visitor, so any text is accepted. A value that no record can have, such as a blank one, finds
 * no redirect. Pass them in the form in which you store them, for example decoded and without the query.
 */
final readonly class ResolveRedirectCommand
{
    /**
     * @throws SeoInvalidArgumentException when the entity type is blank or the language ID is below 1. Your application chooses
     *   these two, not the visitor.
     */
    public function __construct(
        public string $entityType,
        public int $languageId,
        public string $requestedSlug,
        public ?string $requestedPath = null,
    ) {
        if (BlankText::isBlank($this->entityType)) {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        if ($this->languageId < 1) {
            throw SeoInvalidArgumentException::invalidId('languageId');
        }
    }
}
