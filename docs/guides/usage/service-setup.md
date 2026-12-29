# Set Up the Database Services

[Back to the usage guide](../USAGE_GUIDE.md)

Titles that your team edits, and redirects of old URLs, live in two tables of the package. You need this page only for them.
`FluentSeoBuilder`, the presets, sitemaps, and validation work without a database.

## 1. Create the tables

Each table has one SQL file in the package. Run them once on your MySQL database, or copy them into a migration:

```bash
mysql -u USER -p DATABASE < vendor/maatify/php-seo/schema/maa_seo_overrides.sql
```

```bash
mysql -u USER -p DATABASE < vendor/maatify/php-seo/schema/maa_seo_redirects.sql
```

## 2. Connect

Use the PDO connection of your application. It must throw exceptions, which is the default of PHP, and must not use `PDO::CASE_UPPER` or `PDO::NULL_TO_STRING`:

```php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=DATABASE;charset=utf8mb4', $user, $password);
```

## 3. Say how your URLs look

The package does not know your routes. This class gives it the URL of an entity. You choose the entity types and the
language IDs:

```php
use Maatify\Seo\Contract\HostUrlGeneratorInterface;

final class ShopUrlGenerator implements HostUrlGeneratorInterface
{
    public function generateEntityUrl(string $entityType, string $entityId, int $languageId, ?string $slug): string
    {
        // $slug is null for the target of a redirect. Read the current slug from your own tables if the URL needs it.
        return 'https://example.com/' . $entityType . '/' . $entityId . ($slug === null ? '' : '-' . rawurlencode($slug));
    }
}
```

## 4. Create the services

Do this in one place, such as the container of your framework:

```php
use Maatify\Seo\JsonLd\Service\SchemaGeneratorService;
use Maatify\Seo\Metadata\Service\MetaGeneratorService;
use Maatify\Seo\Page\Service\SeoPageRenderService;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;

$urls = new ShopUrlGenerator();
$redirectRepository = new PdoRedirectRepository($pdo);

$metaGenerator = new MetaGeneratorService(
    new SeoOverrideQueryService(new PdoSeoOverrideRepository($pdo)),
    $urls,
);
$redirectManager = new RedirectManagerService(
    new RedirectQueryService($redirectRepository),
    new RedirectCommandService($redirectRepository),
    $urls,
);
$pageRenderer = new SeoPageRenderService($metaGenerator, new SchemaGeneratorService());
```

## 5. Render a page

The title and description of your team, when they exist, replace the defaults. `social` holds the sharing image, `og:type`,
and the site name. Without it, the page has no sharing image, `og:type`, or `twitter:card`:

```php
use Maatify\Seo\Metadata\DTO\SocialDefaultsDTO;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;

$payload = $pageRenderer->render(new RenderSeoPageCommand(
    entityType: 'product',
    entityId: '42',
    languageId: 1,
    defaultTitle: 'Running Shoes',
    defaultDescription: 'Light shoes for every road.',
    slug: 'running-shoes',
    social: new SocialDefaultsDTO(
        imageUrl: 'https://example.com/shoes.jpg',
        type: 'product',
        siteName: 'Example Store',
    ),
));

echo (new SeoHeadHtmlRenderer())->renderPayload($payload);
```

[Metadata with SEO overrides](metadata-overrides.md) explains what replaces what, and
[Redirects and admin tools](redirects-and-admin.md) shows how to save an override.

## 6. Send a redirect

Save a redirect when a URL changes. [Save and look up the same form of the path](redirects-and-admin.md#redirect-resolution):

```php
$redirectManager->recordPermanentRedirect('product', 1, 'old-shoes', 'product', '42');
```

Look for it when your router finds no page for the request, before you send the `404`:

```php
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;

$decision = $redirectManager->resolve(new ResolveRedirectCommand('product', 1, 'old-shoes'));

if ($decision->shouldRedirect && $decision->targetUrl !== null) {
    header('Location: ' . $decision->targetUrl, true, $decision->httpStatus);
    exit;
}

http_response_code($decision->httpStatus === 410 ? 410 : 404); // also 404 when the target has no URL
```

[`pdo-persistence-wiring.php`](../../../examples/pdo-persistence-wiring.php) does these steps on a local MySQL test database, with the factories of `SeoBindings`, and removes its records.

The package returns the decision and never sends it. In a framework, return its own redirect response with the same two values.
