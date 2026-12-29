<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Metadata\DTO\SocialDefaultsDTO;

/** The page defaults and entity identity that MetaGeneratorService needs. */
final readonly class GenerateMetaTagsCommand
{
    /**
     * @param string|null $slug passed to the URL generator; null when the page has none
     * @param string|null $canonicalUrl Null and a blank text use the URL generator. MetaGeneratorService checks the URL, not this constructor.
     * @param SocialDefaultsDTO|null $social Null leaves out the Open Graph type, the Twitter card type, and the image.
     * @throws SeoInvalidArgumentException when a text other than the description and the canonical URL is blank, or $languageId is below 1
     */
    public function __construct(
        public string $entityType,
        public string $entityId,
        public int $languageId,
        public string $defaultTitle,
        public ?string $defaultDescription,
        public ?string $slug = null,
        public ?string $canonicalUrl = null,
        public string $robots = 'index,follow',
        public ?SocialDefaultsDTO $social = null,
    ) {
        if (BlankText::isBlank($this->entityType)) {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        if (BlankText::isBlank($this->entityId)) {
            throw SeoInvalidArgumentException::emptyField('entityId');
        }
        if ($this->slug !== null && BlankText::isBlank($this->slug)) {
            throw SeoInvalidArgumentException::emptyField('slug');
        }
        if ($this->languageId < 1) {
            throw SeoInvalidArgumentException::invalidId('languageId');
        }
        if (BlankText::isBlank($this->defaultTitle)) {
            throw SeoInvalidArgumentException::emptyField('defaultTitle');
        }
        if (BlankText::isBlank($this->robots)) {
            throw SeoInvalidArgumentException::emptyField('robots');
        }
    }
}
