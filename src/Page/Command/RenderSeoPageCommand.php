<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Command;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Hreflang\Builder\HreflangLinkBuilder;
use Maatify\Seo\Hreflang\DTO\HreflangLinkDTO;
use Maatify\Seo\JsonLd\DTO\BreadcrumbListDTO;
use Maatify\Seo\Metadata\DTO\SocialDefaultsDTO;

/** The defaults, entity identity, schemas, breadcrumbs, and hreflang links of one page, for SeoPageRenderService. */
final readonly class RenderSeoPageCommand
{
    /** @var list<HreflangLinkDTO> */
    public array $hreflangLinks;

    /**
     * @param array<mixed> $schemas
     * @param array<int|string, HreflangLinkDTO|array{hreflang?: mixed, url?: mixed}|string> $hreflangLinks the language versions of the page, such as `['ar' => 'https://…']`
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
        public array $schemas = [],
        public ?BreadcrumbListDTO $breadcrumbs = null,
        array $hreflangLinks = [],
        public ?SocialDefaultsDTO $social = null,
    ) {
        $this->hreflangLinks = (new HreflangLinkBuilder())->addMany($hreflangLinks)->all();

        if (BlankText::isBlank($this->entityType)) {
            throw SeoInvalidArgumentException::emptyField('entityType');
        }
        if (BlankText::isBlank($this->entityId)) {
            throw SeoInvalidArgumentException::emptyField('entityId');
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
        if ($this->slug !== null && BlankText::isBlank($this->slug)) {
            throw SeoInvalidArgumentException::emptyField('slug');
        }
        if ($this->canonicalUrl !== null && BlankText::isBlank($this->canonicalUrl)) {
            throw SeoInvalidArgumentException::emptyField('canonicalUrl');
        }

        foreach ($this->schemas as $key => $schema) {
            if (!$schema instanceof \JsonSerializable) {
                throw SeoInvalidArgumentException::invalidSchemaEntry('schemas[' . $key . ']', 'a JsonSerializable schema, such as a JsonLdSchemaDTO or a builder that extends AbstractJsonLdBuilder');
            }
        }
    }
}
