# SEO Library Integration Guide

This guide explains how host applications should integrate the Maatify SEO library. The library is strictly framework-neutral and decoupled from any specific routing, presentation, or DI container.

The Host in these guides is your application: the code that installs the package and calls it.

For the current package contract and complete runtime inventory, see the
[canonical Package Reference](../../SEO_PACKAGE_REFERENCE.md).
For practical choices and executed output examples, see the
[Usage Guide decision map](USAGE_GUIDE.md#capability-decision-map).

---

## 1. Overview

The core philosophy of the SEO library is simple: **it computes data and returns it**.

- The library returns pure DTOs, PHP strings, and standard service results.
- **The host application owns** the HTTP responses, controllers, route definitions, template engines, DI containers, and database wiring.
- The SEO library has zero dependency on frameworks like Slim, Laravel, Symfony, Twig, or Blade.

---

## 2. Recommended Integration Architecture

To keep your application decoupled and testable, follow this data flow:

1.  **Request Handling:** The framework's route or controller receives the HTTP request.
2.  **Data Preparation:** The controller calls your host's internal services to fetch the necessary page/product data.
3.  **SEO Generation:** The controller passes this data into the SEO library (e.g., using `FluentSeoBuilder` or `SeoHeadHtmlRenderer`) to build the DTOs or rendered HTML output.
4.  **Template Rendering:** The controller passes the final SEO output (as a string or a DTO) to the template engine.
5.  **Response:** The controller sends the template output in an HTTP response.

*Best Practice:* Keep the construction of SEO objects in the controller/service layer, not inside the template files.

---

## 3. Templates, Sitemaps, and robots.txt

[Templates and frameworks](usage/templates-and-frameworks.md) has the code for plain PHP, Slim, Laravel, Symfony, Twig, and Blade, and the
routes of `sitemap.xml` and `robots.txt`. The [sitemap](usage/sitemaps.md) and [robots](usage/robots.md) pages explain their input.

---

## 4. SEO Validation Helpers Integration

The `SeoMetaValidator` can be utilized by the host application to run audits on pages without emitting output.

### Background Job or Test Integration
You can build a script to scrape your own site's metadata (or catch it during generation) and run the array through the validator:

```php
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Config\SeoValidationPreset;

// Assume the host app generated the $meta array for a product page
$meta = [
    'title' => 'Awesome Product',
    'description' => 'A great product.',
    // Missing required fields for OG and Canonical, perhaps?
];

// Use a preset like standard() which requires canonical and has a 50 char min description length
$preset = SeoValidationPreset::standard();

$result = SeoMetaValidator::validate($meta, $preset['validationOptions']);

if ($result->hasWarnings) {
    // Log warnings to host monitoring tools
    // e.g. "Page /products/123 generated a description that is too short."
    HostLogger::warning('SEO warnings detected', ['issues' => $result->warnings]);
}

// Calculate an actionable score for the payload
$scoreDto = \Maatify\Seo\Validation\Service\SeoValidationScoreCalculator::score($result, $preset['scoreOptions']);
if (!$scoreDto->isHealthy) {
    HostLogger::error("Unhealthy SEO Score ({$scoreDto->score}/100) generated for product.", ['deductions' => $scoreDto->deductions]);
}
```

### Pre-Render Check Integration
Host frameworks (like Laravel or Slim middleware) can hook the payload to validate before rendering to a template. If warnings occur, you might flash a message to an admin interface or skip outputting broken SEO tags.

---

## 5. Dependency Injection Guidance

While the SEO library provides a `SeoBindings.php` file mapping interfaces to factories, it **does not require** a specific DI container like PHP-DI or Laravel's container.

- **Host App Registration:** `SeoBindings::all()` returns one factory for each service, with the class or interface name as key, in the order in which they need each other. `shared()`, `admin()`, and `web()` return parts of it, and `admin()` and `web()` need the services of `shared()`. Each factory takes an array of the services that already exist, with the same keys. Put your `PDO` under `PDO::class` and, optionally, your URL generator under `HostUrlGeneratorInterface::class`. [`pdo-persistence-wiring.php`](../../examples/pdo-persistence-wiring.php) runs this code:

  ```php
  use Maatify\Seo\Contract\HostUrlGeneratorInterface;
  use Maatify\Seo\Factory\SeoBindings;

  $services = [PDO::class => $pdo, HostUrlGeneratorInterface::class => $urls];
  foreach (SeoBindings::all() as $id => $factory) {
      $services[$id] = $factory($services);
  }
  ```

- **Missing Entries:** A definition throws `SeoConfigurationException` (classification `500`, not safe to show to users) when a dependency is missing or has the wrong type, or when the PDO connection does not use `PDO::ERRMODE_EXCEPTION`, or uses `PDO::CASE_UPPER` or `PDO::NULL_TO_STRING`.
- **Plain PHP Constructors:** Every class in the library can be instantiated via plain PHP `new` using standard constructor injection.

---

## 6. Persistence Integration Guidance

For the steps from the SQL files to a rendered page and a sent redirect, see [Set up the database services](usage/service-setup.md). This section has the details.

The Host creates and configures PDO from its own configuration, then injects that object into the package repository. The connection must use `PDO::ERRMODE_EXCEPTION`, the default since PHP 8.0, because a failed statement would otherwise look like a success. It must not use `PDO::CASE_UPPER` or `PDO::NULL_TO_STRING`. Otherwise, the repository constructor throws `SeoConfigurationException`. The constructor checks these settings once, so do not change them while the repository is in use. The package does not read `.env`, create the Host database connection, own Host configuration, or install/migrate its schema.

The Host owns entity URLs and slug generation, normalization, uniqueness, current values, history, and old-slug lookup. SEO does not require a Slug library or persist slug lifecycle data. It accepts a Host-provided slug only as an optional input to its SEO-owned `HostUrlGeneratorInterface`; if the Host uses a separate Slug library, the Host or an adapter connects it to SEO.

Apply the package-owned SQL asset before constructing the selected repository:

- Redirects: [`schema/maa_seo_redirects.sql`](../../schema/maa_seo_redirects.sql)
- SEO overrides: [`schema/maa_seo_overrides.sql`](../../schema/maa_seo_overrides.sql)

The representative redirect chain is `Host PDO -> PdoRedirectRepository -> RedirectCommandService / RedirectQueryService -> operation -> RedirectDTO`:

```php
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;

// The Host owns these connection values and PDO lifecycle.
$pdo = new PDO($hostDsn, $hostUser, $hostPassword, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$repository = new PdoRedirectRepository($pdo);
$commands = new RedirectCommandService($repository);
$queries = new RedirectQueryService($repository);

$id = $commands->create(new CreateRedirectCommand(
    entityType: 'article',
    languageId: 1,
    requestedSlug: '/old-redirect',
    targetEntityType: 'article',
    targetEntityId: 'post-10',
));
$redirect = $queries->getById($id);
```

`create()` returns the ID of the record, and `getById()` returns a `RedirectDTO` with the stored values. **Result shape verified by the maintained MySQL integration test.**
[`examples/pdo-persistence-wiring.php`](../../examples/pdo-persistence-wiring.php) saves a title and a redirect. To run it, give it a local MySQL test database that has both tables.

The same wiring pattern applies to the other stored domains:

```php
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;
use Maatify\Seo\SeoOverride\Service\SeoOverrideCommandService;
use Maatify\Seo\SeoOverride\Service\SeoOverrideQueryService;

$overrideRepository = new PdoSeoOverrideRepository($pdo);
$overrideCommands = new SeoOverrideCommandService($overrideRepository);
$overrideQueries = new SeoOverrideQueryService($overrideRepository);

```

Both repositories follow the same rules:

| Call | Result |
| --- | --- |
| `create()` | Returns the ID. For a soft-deleted record with the same identity, it takes the old row, writes the new values, and returns the old ID. |
| `create()` for an active record that exists | Throws `SeoCodeAlreadyExistsException`, with the `PDOException` as its previous exception. Every other database error reaches you as the `PDOException`. |
| `update()` | Changes an active record only. The repository returns `true` when an active record exists, even if the values are the same, and `false` otherwise. |
| `softDelete()` | Sets `deleted_at`. The repository returns `false` for a missing or already deleted record. |
| `hardDelete()` | Removes the row, active or soft-deleted. The repository returns `false` when there is no row. |
| `findById()` | Finds soft-deleted records too, and returns `null` when there is none. `getById()` of the query services throws `SeoNotFoundException` instead. |
| `findByEntity()` of the overrides | Returns the active overrides of one entity, one for each language. Pass `includeDeleted: true` for all of them. |

The command services return nothing for an update or a delete, and throw `SeoNotFoundException` where the repository returns `false`.
The query services throw the same exception for a record that does not exist.

Other database errors, such as a missing table, stay a `PDOException`. The paged admin lists read the table with
`maatify/php-persistence`, so they can also throw its exceptions, such as `PaginationExecutionException`. These implement
`Maatify\PhpPersistence\Exception\PhpPersistenceExceptionInterface`, not `SeoExceptionInterface`. The repositories do not begin, commit, or roll back transactions,
so you can wrap several calls in a transaction of your own. If you write your own repository, follow the rules of this table.

The package does not read `.env` files, config files, environment variables, or framework configuration. Do not pass Laravel `Config::get()` or Symfony parameter bags into the package domain layer; resolve those in the Host and pass the configured PDO object.

---

## 7. Current Page and Domain Integration

The package offers both high-level composition helpers and lower-level
builders. Choose the smallest integration surface that fits the Host page:

- Use `SeoPagePresetFactory` or a domain preset factory for a common page shape
  and a ready `SeoPagePresetOutputDTO` containing metadata, social tags,
  schemas, and head HTML.
- Use `SeoPageRenderService` when the Host wants a service to combine
  Host-provided page defaults, active overrides, and schema inputs into a
  `SeoPagePayloadDTO`.
- Use builders and renderers directly when the Host needs its own composition
  or wants to place sections separately.

Presets do not own Host routes, page selection, product lifecycle, or
application data. The render service does not create controllers or HTTP
responses. `SeoHeadHtmlRenderer` renders a payload into an HTML string or DTO;
the Host places and delivers that output.

### 7.1 Metadata and Host URL generation

The Host supplies entity identity and fallback title/description to
`MetaGeneratorService`. The service queries the active SEO override through
`SeoOverrideQueryService`, keeps defaults when no override is found, and returns
a `MetaTagsDTO`. The Host may configure the service with an implementation of
`HostUrlGeneratorInterface`; that adapter owns URL construction from the Host's
route and entity rules. A non-blank explicit canonical in the command takes
precedence over the optional generated URL, and no URL generator means the
canonical may remain `null`. Either URL must be an absolute HTTP or HTTPS URL, or the
service throws `SeoInvalidArgumentException`. See the [MetaGeneratorService contract](../SEO/library/META_GENERATOR_SERVICE_CONTRACT.md)
for the exact trimming, fallback, exception, and output rules.

```php
use Maatify\Seo\Metadata\Command\GenerateMetaTagsCommand;

$metaTags = $metaGenerator->generate(new GenerateMetaTagsCommand(
    entityType: 'product',
    entityId: (string) $product->id,
    languageId: $languageId,
    defaultTitle: $product->name,
    defaultDescription: $product->description,
    slug: $product->slug,
));
```

`MetaGeneratorService` does not own the Host's route definitions, URL policy,
entity lookup, or lifecycle. For persisted overrides, use the package's
`SeoOverrideQueryService` and configured repository; the Host supplies its PDO
connection, while the package provides PDO adapters and schemas for its own
tables as described in [Persistence Integration](#6-persistence-integration-guidance).
The runnable [override/default example](../../examples/seo-override-meta-generation.php)
prints the selected title, description, canonical, and serialized result.

### 7.2 Presets and page rendering

For a common product page, a Host can use a domain preset and render its output:

```php
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;

$preset = EcommerceSeoPresetFactory::productDetail(
    title: $product->name,
    description: $product->description,
    product: [
        'name' => $product->name,
        'sku' => $product->sku,
        'price' => $product->price,
        'currency' => $product->currency,
    ],
    options: ['canonicalUrl' => $canonicalUrl],
);

$headHtml = $preset->html;
```

Other factories cover generic, content, and local-business page compositions.
The preset result exposes `metaTags`, `canonicalUrl`, `robots`, `socialTags`,
`socialHtml`, `schemas`, `html`, and `hreflangLinks` for Host use.
See the executed [preset example](../../examples/seo-page-presets.php) for the
serialized fields and the [page-render example](../../examples/seo-page-render.php)
for `SeoPagePayloadDTO` plus rendered head output.

When a Host instead wants the service orchestration path, it passes a
`RenderSeoPageCommand` to `SeoPageRenderService::render()`. The command carries
Host identifiers and defaults, plus optional schemas, breadcrumbs, hreflang links, and
`social` values.
`RenderSeoPageCommand::$schemas` accepts values that implement
`JsonSerializable`. The JSON-LD builders of the package implement it, so you can
pass them directly, next to schema DTOs. The returned
`SeoPagePayloadDTO` carries metadata and generated schema DTOs;
`SeoHeadHtmlRenderer::renderPayload()` can produce the head HTML.

`renderWithRedirectDecision($command, $requestedSlug, $requestedPath)` does the same, and also puts a
`RedirectDecisionDTO` in `redirectDecision` of the payload. It needs a `RedirectManagerService` in the constructor.
The Host turns that decision into an HTTP response. `withSitemapXml($command, $sitemapXml)` carries a sitemap that you
built before. `generateUrlSitemap()` and `generateSitemapIndex()` need a `SitemapGeneratorService`.

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;

$productSchema = (new ProductJsonLdBuilder())->setName($product->name);

$payload = $seoPageRenderService->render(new RenderSeoPageCommand(
    entityType: 'product',
    entityId: (string) $product->id,
    languageId: $languageId,
    defaultTitle: $product->name,
    defaultDescription: $product->description,
    slug: $product->slug,
    schemas: [$productSchema],
));

$headHtml = (new SeoHeadHtmlRenderer())->renderPayload($payload);
```

### 7.3 Canonical and hreflang integration

Use `CanonicalUrlBuilder` to assemble a canonical URL from Host-approved base,
path, and query values, or use the metadata service's canonical input and
Host URL generator boundary. `HreflangLinkBuilder` composes alternate links and
`HreflangLinkRenderer` renders link tags. These APIs generate values; profile
validation is a separate step.

`GoogleCanonicalValidator` returns a separate result for the
canonical candidate. `GoogleHreflangClusterValidator` accepts a cluster input
and checks its defined lexical and relationship boundaries, including usable
URLs, self-references, reciprocity, and consistent alternate sets. Neither
builder output nor these checks prove language-tag membership in an ISO
registry, and the Host chooses when and where to run validation.
The [canonical/robots example](../../examples/meta-robots-canonical.php) and
[hreflang example](../../examples/hreflang-generation.php) show emitted values.

### 7.4 Admin-domain integration

The Admin services are constructed around the Redirect and SeoOverride services, which use the same repository adapter described in [Persistence Integration](#6-persistence-integration-guidance). For redirects, the complete dependency chain is:

```php
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectCommandService;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectQueryService;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;

$redirectRepository = new PdoRedirectRepository($pdo);
$adminRedirectCommands = new AdminRedirectCommandService(new RedirectCommandService($redirectRepository));
$adminRedirectQueries = new AdminRedirectQueryService(new RedirectQueryService($redirectRepository));

$redirectId = $adminRedirectCommands->create(new CreateAdminRedirectCommand(
    entityType: 'article',
    languageId: 1,
    requestedSlug: '/old-article',
    targetEntityType: 'article',
    targetEntityId: 'post-10',
)); // int
$redirect = $adminRedirectQueries->getById($redirectId); // AdminRedirectDTO
```

`update()`, `softDelete()`, and `hardDelete()` return nothing, and throw `SeoNotFoundException` as described in
[Persistence Integration](#6-persistence-integration-guidance). To see the new values after an update, call `getById()`. `AdminRedirectListService` lists, filters, and searches the redirects [page by page](usage/redirects-and-admin.md#list-the-records).

`AdminSeoOverrideCommandService` and `AdminSeoOverrideQueryService` work the same way, with `AdminSeoOverrideDTO` and `AdminSeoOverrideListService`. For the preview and import helpers, see
[Redirects and admin tools](usage/redirects-and-admin.md).

The other Admin service constructors wrap their corresponding SeoOverride services from the persistence wiring above:

```php
use Maatify\Seo\SeoOverride\Management\Service\AdminSeoOverrideCommandService;
use Maatify\Seo\SeoOverride\Management\Service\AdminSeoOverrideQueryService;

$adminOverrideCommands = new AdminSeoOverrideCommandService($overrideCommands);
$adminOverrideQueries = new AdminSeoOverrideQueryService($overrideQueries);
```

`AdminSeoOverrideQueryService` reads the stored records. It does not build page metadata: `MetaGeneratorService` reads the active override when you generate the page.

A redirect record does not follow the slugs of your entities. When a URL changes, your application decides whether to save a redirect, and it sends the redirect
response. `SerpPreviewFactory` and `SocialPreviewFactory` return data and warnings for your own admin screen.

The Host owns Admin UI, routes/controllers, authentication, authorization,
permissions, and application workflow. It decides who may invoke an operation,
how to present the DTOs, and when to persist or apply the result. Import/export
can work with the package's DTOs and configured repositories; they do not
provide bulk Admin workflows or Host-specific entity mapping automatically. A
dry-run `SeoMetadataImporter::importArray($payload, true)` validates and counts
importable rows without writing them, and applies the same row rules as the
import, such as the accepted redirect status codes; a non-dry-run import requires the
relevant repositories. Rows without a repository and rows with a `deleted_at` value are counted as skipped, while
wrong and duplicate rows are in the result's failure count and errors. A row with a wrong form, such as a missing slug, stops the import before
it writes anything. A dry run does not find duplicates. A database
error stops the import and reaches you, so when you need all rows or none, run it in a transaction, and roll back also when the result has failures.
Executed output is available in the [Redirect example](../../examples/redirect-management.php) and
[override example](../../examples/seo-override-meta-generation.php),
[preview example](../../examples/admin-previews.php), and
[import/export example](../../examples/import-export.php).

### 7.5 Search Console, Merchant Center, IndexNow, and Bing Webmaster

For Search Console, compose `SearchConsoleInspectionService` with
`SearchConsoleResponseMapper` and a Host implementation of
`SearchConsoleTransportInterface`. The package validates request criteria, invokes
the transport, and returns mapped provider evidence in typed result DTOs. The
Host supplies HTTP and OAuth handling, credentials, and decoded transport
responses. Search Console results remain separate from generic SEO validation,
scores, and reports; an absent rich-results result remains absent rather than
being treated as a pass.

`SearchConsoleAnalyticsService` reads the performance report in the same way, through
`SearchConsoleAnalyticsTransportInterface`. `IndexNowService` submits changed pages
through `IndexNowTransportInterface`, and needs a key file on your site instead of
OAuth. `BingWebmasterReportService` reads the reports of Bing through
`BingWebmasterTransportInterface`, with an API key or OAuth. See
[Search Console](usage/search-console.md#performance-reports),
[IndexNow](usage/index-now.md), and [Bing Webmaster reports](usage/bing-webmaster.md).

For Merchant Center, use `MerchantCenterDiagnosticsService`,
`MerchantCenterResponseMapper`, and a Host implementation of
`MerchantCenterTransportInterface`. The service returns typed product or
aggregate diagnostic DTOs. The Host owns HTTP, OAuth, credentials, decoded
responses, pagination using the returned page token, and scheduling. The
package maps provider evidence; it does not synthesize a separate overall
eligibility verdict or automatically remediate provider issues.

All provider families distinguish invalid request input from malformed
responses and transport failures. IndexNow has no exception for a malformed response. Invalid requests use the package's safe
validation exception family; malformed responses and transport errors use its
system-error family. A transport exception may expose the provider response
code through its `httpStatus` property, while the shared application
`getHttpStatus()` remains the package's system-error status. Its `isRetryable()`
is `true` for a provider 429 or 503 only, and for Bing also for its error codes 4
and 5 (too many requests); the Host still decides whether and when
to retry. For a non-2xx response, `getMeta()` holds `provider_http_status` and,
when the response has them, `provider_status` (such as `RESOURCE_EXHAUSTED`) and
`provider_reason` (such as `rateLimitExceeded`). The reason comes from Merchant
API `ErrorInfo` details when they exist, with `metadata.REASON` first, and
otherwise from `errors[0].reason`. A 429 can mean that a daily quota is used up;
for Merchant API, the reason tells `QUOTA_TOO_MANY_REQUESTS` (daily) from
`QUOTA_REQUEST_RATE_TOO_HIGH` (per minute). The meta leaves out the provider's
message and other details, which can hold account data. Do not convert a
provider HTTP code such as 403 directly into an application HTTP 403; map the
package exception according to the Host's application error policy. See
[`SEO_PACKAGE_REFERENCE.md`](../../SEO_PACKAGE_REFERENCE.md) for the exact
exception taxonomy.
The [Search Console example](../../examples/search-console-response-mapping.php)
and [Merchant Center example](../../examples/merchant-center-diagnostics.php)
show sample payloads and mapped package DTOs without making network calls.

## 8. Error Handling

The package returns validation diagnostics for content findings such as missing or short metadata. Invalid command/configuration values throw `SeoInvalidArgumentException`; missing query results throw `SeoNotFoundException`; a duplicate record in a PDO create is reported as `SeoCodeAlreadyExistsException`, and every other database error reaches you as `PDOException`. Those outcomes are different: ordinary SEO warnings do not become exceptions. The package does not send an HTTP response.

For example, a Host can catch a missing redirect separately and choose its own API/UI outcome:

```php
use Maatify\Seo\Exception\SeoNotFoundException;

try {
    $redirect = $adminRedirectQueries->getById(17);
} catch (SeoNotFoundException $exception) {
    error_log($exception::class . ': ' . $exception->getMessage());
    $hostOutcome = ['httpStatus' => 404, 'code' => 'seo_redirect_not_found'];
}
```

Invalid command input and a duplicate stored identity have distinct catches. A second active redirect with the same `(entity_type, language_id, requested_slug)` throws `SeoCodeAlreadyExistsException`:

```php
use Maatify\Seo\Exception\SeoCodeAlreadyExistsException;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;

try {
    $commands->create(new CreateRedirectCommand('article', 1, '/old', null, null, 308));
} catch (SeoInvalidArgumentException $exception) {
    error_log($exception::class . ': ' . $exception->getMessage());
    $hostOutcome = ['httpStatus' => 400, 'code' => 'invalid_seo_input'];
}

try {
    // An active redirect with this slug already exists.
    $commands->create(new CreateRedirectCommand('article', 1, '/old-redirect', 'article', 'post-duplicate'));
} catch (SeoCodeAlreadyExistsException $exception) {
    error_log($exception::class . ': ' . $exception->getMessage());
    $hostOutcome = ['httpStatus' => 409, 'code' => 'seo_redirect_conflict'];
}
```

[`exception-handling.php`](../../examples/exception-handling.php) shows this for a wrong value, a missing record, and a duplicate, without a database.

`SeoConfigurationException` reports a PDO connection without `PDO::ERRMODE_EXCEPTION`, or with `PDO::CASE_UPPER` or `PDO::NULL_TO_STRING`, or a missing optional service: `RedirectManagerService` throws it when it records a redirect without a `RedirectCommandService`, and `SeoPageRenderService` throws it when a method needs a service that it did not receive. The PDO duplicate path throws `SeoCodeAlreadyExistsException`. `SeoPersistenceException` reports a row with a missing or wrong value, such as a redirect with status 200, or a new row without a valid ID. No current operation throws `SeoConflictException`; the package keeps it for conflicts that are not duplicates. Catch the concrete type the operation documents instead of assuming all conflicts share one concrete class.

The exception classes of the package also have `getErrorCode()`, `getCategory()`, `getHttpStatus()`, `isSafe()`, `isRetryable()`, and `getMeta()`.
The interface `SeoExceptionInterface` only extends `Throwable`, so catch a class when you need these methods.

`getHttpStatus()` is the class of the error: `404` for not found, `400` for a wrong argument, and `409` for a conflict. It is a suggestion, and your application
chooses the real response. Log internal errors, and do not show their messages to users.

A failed request to a provider has two statuses:

| Exception | `getHttpStatus()` | Provider's status |
| --- | --- | --- |
| invalid request, thrown before the call | `400` | none |
| malformed response | `500` | none |
| failed transport | `500` | in the `httpStatus` property, such as `403` |

A provider HTTP 403 is evidence about the provider request. It does not automatically become the Host application's HTTP 403. Your application chooses its own
response. [`provider-failure-handling.php`](../../examples/provider-failure-handling.php) shows this without contacting Google: Google's status is `403`, the package's is `500`, and the application answers `502`.

---

## 9. SEO Reports

For the mistakes that applications often make, see [Common Mistakes](USAGE_GUIDE.md#common-mistakes).

`SeoValidationReportBuilder` runs the validator and the score calculator, and returns one `SeoValidationReportDTO`. For many pages at once, use
`SeoValidationBatchReportBuilder::build()`. The exporters turn both reports into an array, JSON, a short summary, or Markdown.
[Validation](usage/validation.md) has the full examples.

```php
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;
use Maatify\Seo\Validation\Config\SeoValidationPreset;

$preset = SeoValidationPreset::standard();

$report = SeoValidationReportBuilder::build(
    meta: $pageMetaData,
    validationOptions: $preset['validationOptions'],
    scoreOptions: $preset['scoreOptions'],
    context: ['url' => 'https://example.com/blog/hello-world', 'entityType' => 'blog']
);

// Send the report array to a dashboard, logging service, or API response
return new JsonResponse($report->toArray());
```

The report builder is completely framework-neutral. It simply returns a DTO and has zero side effects: it does not mutate your original metadata, change internal validator logic, or emit any HTTP headers, routes, controllers, or responses.

If you are exporting the report to external dashboards, QA tools, or CI environments, the `SeoValidationReportExporter` can provide the same data in JSON, compact summary arrays, or Markdown:

```php
use Maatify\Seo\Validation\Mapper\SeoValidationReportExporter;

// For a dashboard API
return new JsonResponse(SeoValidationReportExporter::toSummaryArray($report));

// For a CLI tool or GitHub Action output
echo SeoValidationReportExporter::toMarkdown($report);
```
