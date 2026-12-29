<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/in-memory-repositories.php';

use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\WebPageSchemaDTO;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Metadata\Service\MetaGeneratorService;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Page\Service\SeoPageRenderService;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;

// Your application knows its URLs, so it writes this class.
final class ExampleHostUrlGenerator implements HostUrlGeneratorInterface
{
    public function generateEntityUrl(string $entityType, string $entityId, int $languageId, ?string $slug): string
    {
        $language = $languageId === 1 ? 'en' : 'lang-' . $languageId;

        return 'https://example.com/' . $language . '/' . rawurlencode($entityType) . '/' . rawurlencode($slug ?? $entityId);
    }
}

$pageRenderer = new SeoPageRenderService(
    new MetaGeneratorService(new SeoOverrideQueryService(new InMemorySeoOverrideRepository()), new ExampleHostUrlGenerator()),
    new SchemaGeneratorService(),
);

$payload = $pageRenderer->render(new RenderSeoPageCommand(
    entityType: 'page',
    entityId: '42',
    languageId: 1,
    defaultTitle: 'About Example.com',
    defaultDescription: 'Learn how Example.com helps teams publish discoverable content.',
    slug: 'about',
    robots: 'index,follow',
    schemas: [
        (new OrganizationJsonLdBuilder())->setName('Example.com')->setUrl('https://example.com/'),
        new WebPageSchemaDTO(
            name: 'About Example.com',
            url: 'https://example.com/en/page/about',
            description: 'Learn how Example.com helps teams publish discoverable content.',
        ),
    ],
));

echo "--- The HTML for <head> ---\n";
echo (new SeoHeadHtmlRenderer())->renderPayload($payload) . "\n\n";

echo "--- The same page as data ---\n";
echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
