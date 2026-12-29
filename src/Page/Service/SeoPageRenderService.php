<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Service;

use Maatify\Seo\Exception\SeoConfigurationException;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\DTO\BreadcrumbSchemaDTO;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Metadata\Command\GenerateMetaTagsCommand;
use Maatify\Seo\Metadata\Service\MetaGeneratorService;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\DTO\SeoPagePayloadDTO;
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDecisionDTO;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\Sitemap\DTO\SitemapGenerationResultDTO;
use Maatify\Seo\Sitemap\Service\SitemapGeneratorService;

/** Composes one page: its metadata with the saved override, and its schemas in one graph. It returns data, not HTML. */
final readonly class SeoPageRenderService
{
    /**
     * @param RedirectManagerService|null $redirectManagerService needed only by renderWithRedirectDecision()
     * @param SitemapGeneratorService|null $sitemapGeneratorService needed only by generateUrlSitemap() and generateSitemapIndex()
     */
    public function __construct(
        private MetaGeneratorService $metaGeneratorService,
        private SchemaGeneratorService $schemaGeneratorService,
        private ?RedirectManagerService $redirectManagerService = null,
        private ?SitemapGeneratorService $sitemapGeneratorService = null,
    ) {}

    /**
     * Builds the meta tags and schemas of a page. An active SEO override replaces the default title and description.
     * The schemas and the breadcrumbs become one JSON-LD graph.
     *
     * @throws SeoInvalidArgumentException when the canonical URL of the command or of the URL generator is not valid, or a schema object gives no data
     * @throws \Maatify\Seo\Exception\SeoPersistenceException when the stored override has a missing or wrong value
     * @throws \Maatify\Seo\JsonLd\Exception\JsonLdBuildException when a schema builder contains itself or has more than 512 levels
     */
    public function render(RenderSeoPageCommand $command): SeoPagePayloadDTO
    {
        return new SeoPagePayloadDTO(
            metaTags: $this->metaGeneratorService->generate($this->createMetaCommand($command)),
            schemas: $this->generateSchemas($command),
            hreflangLinks: $command->hreflangLinks,
        );
    }

    /**
     * Does the same as render(), and also looks for a redirect of the request. Your application sends the redirect.
     * Needs a RedirectManagerService in the constructor.
     *
     * @throws SeoConfigurationException when the constructor got no RedirectManagerService
     * @throws SeoInvalidArgumentException when the canonical URL of the command or of the URL generator is not valid, the URL generator gives a
     *   wrong redirect target, or a schema object gives no data
     * @throws \Maatify\Seo\Exception\SeoPersistenceException when the stored override or redirect has a missing or wrong value
     * @throws \Maatify\Seo\JsonLd\Exception\JsonLdBuildException when a schema builder contains itself or has more than 512 levels
     */
    public function renderWithRedirectDecision(
        RenderSeoPageCommand $command,
        string $requestedSlug,
        ?string $requestedPath = null,
    ): SeoPagePayloadDTO {
        return new SeoPagePayloadDTO(
            metaTags: $this->metaGeneratorService->generate($this->createMetaCommand($command)),
            schemas: $this->generateSchemas($command),
            hreflangLinks: $command->hreflangLinks,
            redirectDecision: $this->resolveRedirect($command->entityType, $command->languageId, $requestedSlug, $requestedPath),
        );
    }

    /**
     * Builds a sitemap from SitemapUrlDTO objects. Needs a SitemapGeneratorService in the constructor.
     *
     * @param array<mixed> $urls
     * @throws SeoConfigurationException when the constructor got no SitemapGeneratorService
     * @throws SeoInvalidArgumentException when the list is empty, an entry has another type or a wrong value, or the file breaks a limit of the
     *   protocol
     */
    public function generateUrlSitemap(array $urls): SitemapGenerationResultDTO
    {
        return $this->requireSitemapGenerator()->generateUrlSitemap($urls);
    }

    /**
     * Builds a sitemap index from SitemapIndexEntryDTO objects. Needs a SitemapGeneratorService in the constructor.
     *
     * @param array<mixed> $entries
     * @throws SeoConfigurationException when the constructor got no SitemapGeneratorService
     * @throws SeoInvalidArgumentException when the list is empty, an entry has another type or a wrong value, or the file breaks a limit of the
     *   protocol
     */
    public function generateSitemapIndex(array $entries): SitemapGenerationResultDTO
    {
        return $this->requireSitemapGenerator()->generateSitemapIndex($entries);
    }

    /**
     * Does the same as render(), and carries a sitemap that you built before in the same payload.
     *
     * @throws SeoInvalidArgumentException when $sitemapXml is blank, the canonical URL of the command or of the URL generator is not valid, or a
     *   schema object gives no data
     * @throws \Maatify\Seo\Exception\SeoPersistenceException when the stored override has a missing or wrong value
     * @throws \Maatify\Seo\JsonLd\Exception\JsonLdBuildException when a schema builder contains itself or has more than 512 levels
     */
    public function withSitemapXml(RenderSeoPageCommand $command, string $sitemapXml): SeoPagePayloadDTO
    {
        return new SeoPagePayloadDTO(
            metaTags: $this->metaGeneratorService->generate($this->createMetaCommand($command)),
            schemas: $this->generateSchemas($command),
            hreflangLinks: $command->hreflangLinks,
            sitemapXml: $sitemapXml,
        );
    }

    private function resolveRedirect(
        string $entityType,
        int $languageId,
        string $requestedSlug,
        ?string $requestedPath,
    ): RedirectDecisionDTO {
        if ($this->redirectManagerService === null) {
            throw SeoConfigurationException::missingDependency(RedirectManagerService::class);
        }

        return $this->redirectManagerService->resolve(new ResolveRedirectCommand(
            $entityType,
            $languageId,
            $requestedSlug,
            $requestedPath,
        ));
    }

    private function createMetaCommand(RenderSeoPageCommand $command): GenerateMetaTagsCommand
    {
        return new GenerateMetaTagsCommand(
            $command->entityType,
            $command->entityId,
            $command->languageId,
            $command->defaultTitle,
            $command->defaultDescription,
            $command->slug,
            $command->canonicalUrl,
            $command->robots,
            $command->social,
        );
    }

    /**
     * @return list<JsonLdSchemaDTO>
     */
    private function generateSchemas(RenderSeoPageCommand $command): array
    {
        $schemas = $command->schemas;
        if ($command->breadcrumbs !== null) {
            $schemas[] = new BreadcrumbSchemaDTO($command->breadcrumbs);
        }

        if ($schemas === []) {
            return [];
        }

        /** @var list<\JsonSerializable> $schemasList */
        $schemasList = array_values($schemas);
        return [$this->schemaGeneratorService->generateGraph($schemasList)];
    }

    private function requireSitemapGenerator(): SitemapGeneratorService
    {
        if ($this->sitemapGeneratorService === null) {
            throw SeoConfigurationException::missingDependency(SitemapGeneratorService::class);
        }

        return $this->sitemapGeneratorService;
    }
}
