<?php

declare(strict_types=1);

namespace Maatify\Seo\Metadata\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\Metadata\Command\GenerateMetaTagsCommand;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;

/** Builds the metadata of an entity from your defaults and its saved SEO override. */
final readonly class MetaGeneratorService
{
    public function __construct(
        private SeoOverrideQueryService $overrideQueryService,
        private ?HostUrlGeneratorInterface $urlGenerator = null,
    ) {}

    /**
     * Builds host-agnostic meta tags from host-provided defaults.
     *
     * Missing SEO overrides are expected for most entities, so the query service's
     * not-found exception is treated as "no override" and the defaults are used.
     *
     * @throws SeoInvalidArgumentException When the canonical URL of the command or of the URL generator is not a valid absolute HTTP or HTTPS URL.
     */
    public function generate(GenerateMetaTagsCommand $command): MetaTagsDTO
    {
        $title = trim($command->defaultTitle);
        $description = $this->normalizeNullableString($command->defaultDescription);

        try {
            $override = $this->overrideQueryService->getActiveForEntity(
                $command->entityType,
                $command->entityId,
                $command->languageId,
            );

            $overrideTitle = $this->normalizeNullableString($override->metaTitle);
            if ($overrideTitle !== null) {
                $title = $overrideTitle;
            }

            $overrideDescription = $this->normalizeNullableString($override->metaDescription);
            if ($overrideDescription !== null) {
                $description = $overrideDescription;
            }
        } catch (SeoNotFoundException) {
            // No override exists for this entity/language; keep host-provided defaults.
        }

        $canonicalUrl = $this->resolveCanonicalUrl($command);
        $social = $command->social;
        // A text without an image describes nothing.
        $imageAlt = $social?->imageUrl === null ? null : $social->imageAlt;

        return new MetaTagsDTO(
            title: $title,
            description: $description,
            canonicalUrl: $canonicalUrl,
            robots: trim($command->robots),
            openGraphTitle: $title,
            openGraphDescription: $description,
            openGraphUrl: $canonicalUrl,
            twitterTitle: $title,
            twitterDescription: $description,
            openGraphType: $social?->type,
            openGraphImage: $social?->imageUrl,
            twitterCard: $social === null ? null : $social->twitterCard ?? ($social->imageUrl === null ? 'summary' : 'summary_large_image'),
            twitterImage: $social?->imageUrl,
            openGraphSiteName: $social?->siteName,
            openGraphLocale: $social?->locale,
            openGraphImageAlt: $imageAlt,
            twitterSite: $social?->twitterSite,
            twitterCreator: $social?->twitterCreator,
            twitterImageAlt: $imageAlt,
            openGraphImageWidth: $social?->imageUrl === null ? null : $social->imageWidth,
            openGraphImageHeight: $social?->imageUrl === null ? null : $social->imageHeight,
        );
    }

    private function resolveCanonicalUrl(GenerateMetaTagsCommand $command): ?string
    {
        $canonicalUrl = HttpUrlValidator::requireValidOrBlank($command->canonicalUrl, 'canonicalUrl') ?? '';
        if ($canonicalUrl !== '') {
            return $canonicalUrl;
        }

        if ($this->urlGenerator === null) {
            return null;
        }

        $generatedUrl = $this->urlGenerator->generateEntityUrl(
            $command->entityType,
            $command->entityId,
            $command->languageId,
            $command->slug,
        );
        $generatedUrl = HttpUrlValidator::requireValidOrBlank($generatedUrl, 'generateEntityUrl');

        return $generatedUrl === '' ? null : $generatedUrl;
    }

    private function normalizeNullableString(?string $value): ?string
    {
        return $value === null || BlankText::isBlank($value) ? null : trim($value);
    }
}
