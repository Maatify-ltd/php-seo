<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Metadata\Command\GenerateMetaTagsCommand;
use Maatify\Seo\Metadata\DTO\SocialDefaultsDTO;
use Maatify\Seo\Metadata\Service\MetaGeneratorService;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Page\Service\SeoPageRenderService;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\DTO\SeoOverrideDTO;
use Maatify\Seo\SeoOverride\Repository\SeoOverrideRepositoryInterface;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;

/*
 * The sharing values of a command reach the page through both services.
 */

function metaGeneratorSocialAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

$repository = new class implements SeoOverrideRepositoryInterface {
    public function create(CreateSeoOverrideCommand $command): int
    {
        return 1;
    }
    public function update(UpdateSeoOverrideCommand $command): bool
    {
        return false;
    }
    public function findById(int $id): ?SeoOverrideDTO
    {
        return null;
    }
    public function findActiveForEntity(string $entityType, string $entityId, int $languageId): ?SeoOverrideDTO
    {
        return null;
    }
    public function findByEntity(string $entityType, string $entityId, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return [];
    }
    public function softDelete(int $id): bool
    {
        return false;
    }
    public function hardDelete(int $id): bool
    {
        return false;
    }
};
$service = new SeoPageRenderService(new MetaGeneratorService(new SeoOverrideQueryService($repository)), new SchemaGeneratorService());
$social = static function (?SocialDefaultsDTO $social) use ($service): string {
    $payload = $service->render(new RenderSeoPageCommand('product', '42', 1, 'Mug', null, social: $social));
    $html = (new SeoHeadHtmlRenderer())->renderPayload($payload);

    return implode("\n", array_values(array_filter(explode("\n", $html), static fn(string $line): bool => preg_match('/"(?:og|twitter):/', $line) === 1 && !str_contains($line, ':title"'))));
};

metaGeneratorSocialAssertSame('without social', '', $social(null));
metaGeneratorSocialAssertSame('without an image', '<meta property="og:type" content="website">' . "\n" . '<meta name="twitter:card" content="summary">', $social(new SocialDefaultsDTO()));
metaGeneratorSocialAssertSame('every value', implode("\n", [
    '<meta property="og:type" content="product">',
    '<meta property="og:site_name" content="Shop">',
    '<meta property="og:locale" content="ar_EG">',
    '<meta property="og:image" content="https://example.com/a.jpg">',
    '<meta property="og:image:alt" content="A mug">',
    '<meta name="twitter:card" content="summary_large_image">',
    '<meta name="twitter:site" content="@shop">',
    '<meta name="twitter:creator" content="@me">',
    '<meta name="twitter:image" content="https://example.com/a.jpg">',
    '<meta name="twitter:image:alt" content="A mug">',
]), $social(new SocialDefaultsDTO('https://example.com/a.jpg', 'A mug', 'product', 'Shop', 'ar_EG', null, '@shop', '@me')));
metaGeneratorSocialAssertSame('a chosen card', true, str_contains($social(new SocialDefaultsDTO('https://example.com/a.jpg', twitterCard: 'summary')), 'content="summary">'));
metaGeneratorSocialAssertSame('an empty string leaves out one tag', '<meta property="og:locale" content="en_US">', $social(new SocialDefaultsDTO(type: '', siteName: '', locale: 'en_US', twitterCard: '')));

try {
    new SocialDefaultsDTO('/a.jpg');
    metaGeneratorSocialAssertSame('a relative image', 'an exception', 'no exception');
} catch (SeoInvalidArgumentException) {
}

metaGeneratorSocialAssertSame('an image text without an image', false, str_contains($social(new SocialDefaultsDTO(imageAlt: 'A mug')), ':alt"'));
metaGeneratorSocialAssertSame('an image with its size', true, str_contains($social(new SocialDefaultsDTO(imageUrl: 'https://example.com/a.jpg', imageWidth: 1200, imageHeight: 630)), 'og:image:width" content="1200">' . "\n" . '<meta property="og:image:height" content="630">'));
metaGeneratorSocialAssertSame('a size without an image', false, str_contains($social(new SocialDefaultsDTO(imageWidth: 1200, imageHeight: 630)), 'og:image'));
$canonical = (new MetaGeneratorService(new SeoOverrideQueryService($repository)))->generate(new GenerateMetaTagsCommand('page', '1', 1, 'Page', null, canonicalUrl: "\u{FEFF} https://example.com/a\u{A0}\u{200B}"));
metaGeneratorSocialAssertSame('a canonical URL without spaces at its ends', ['https://example.com/a', 'https://example.com/a'], [$canonical->canonicalUrl, $canonical->openGraphUrl]);

echo "Meta generator social default tests passed\n";
