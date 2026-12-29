# Redirects and Admin Tools

[Back to the usage guide](../USAGE_GUIDE.md)

To create the tables and the services of this page, see [Set up the database services](service-setup.md).

The package's Admin types are domain operations and data helpers, not an Admin application. `AdminRedirectCommandService` creates, updates, and deletes redirect records, `AdminRedirectQueryService` reads one, and `AdminRedirectListService` lists them; `AdminSeoOverrideCommandService`, `AdminSeoOverrideQueryService`, and `AdminSeoOverrideListService` do the same for overrides. Redirect decisions and configured status values are domain data for the Host to apply to its HTTP response. Redirect records are independent of slug lifecycle; the Host decides when a route change should create a redirect.

`SerpPreviewFactory` and `SocialPreviewFactory` can consume a preset or `MetaTagsDTO` and return preview DTOs with missing-field warnings. `SeoMetadataExporter` serializes override and redirect data; `SeoMetadataImporter` validates JSON/array payloads and supports dry runs. The sections below show their input beside the output.

Supply the package repository implementations only when the importer is intended to write those sections; an unconfigured importer can still validate and run a dry run.

The Host owns Admin UI, routes, controllers, authentication, permissions, and workflow. It chooses which service results to display, when to invoke writes, and how to map domain outcomes to HTTP behavior.

## Admin CRUD calls and returned values

The Admin services accept Admin command DTOs and return identifiers, `void`, Admin DTOs, or, from the list services, a [page of Admin DTOs](#list-the-records). Their repository wiring is shown in [Admin-domain integration](../INTEGRATION_GUIDE.md#74-admin-domain-integration); the calls below use those `Admin*Service` APIs directly.

```php
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\UpdateAdminRedirectCommand;

$redirectId = $adminRedirectCommands->create(new CreateAdminRedirectCommand(
    entityType: 'admin-example',
    languageId: 1,
    requestedSlug: '/admin-old-path',
    targetEntityType: 'product',
    targetEntityId: '42',
)); // int

$adminRedirectCommands->update(new UpdateAdminRedirectCommand(
    id: $redirectId,
    targetEntityType: 'product',
    targetEntityId: '43',
    httpStatus: 301,
)); // void

$redirect = $adminRedirectQueries->getActiveByRequestedSlug('admin-example', 1, '/admin-old-path'); // AdminRedirectDTO
$adminRedirectCommands->softDelete($redirectId); // void
$deleted = $adminRedirectQueries->getById($redirectId); // DTO remains queryable; isDeleted is true
$adminRedirectCommands->hardDelete($redirectId); // void; physical deletion
```

`httpStatus` accepts these values:

| Status | Use |
|---|---|
| `301` (default) | The page moved permanently. |
| `302` | The page moved for a limited time. The old URL can stay in search results. |
| `307` | Like `302`, but the client must repeat the request with the same method, such as `POST`. |
| `410` | The page is gone. It needs no target. |

Google treats `307` like `302`, and `308` like `301` ([HTTP status codes](https://developers.google.com/crawling/docs/troubleshooting/http-status-codes)). The package rejects `303`, `308`, and every other status with `SeoInvalidArgumentException`. `RedirectManagerService` has `recordPermanentRedirect()`, `recordTemporaryRedirect()`, and `recordGoneRedirect()`.

The serialized `AdminRedirectDTO` after the update has this shape. The ID and the dates come from your repository:

```json
{
  "id": 2,
  "entity_type": "admin-example",
  "language_id": 1,
  "requested_slug": "/admin-old-path",
  "target_entity_type": "product",
  "target_entity_id": "43",
  "http_status": 301,
  "is_deleted": false,
  "created_at": "2026-09-08T12:00:00+00:00",
  "deleted_at": null
}
```

What the other calls do:

- `getById()` also returns a soft-deleted redirect, with `isDeleted: true`.
- `update()` and `softDelete()` throw `SeoNotFoundException` for a missing or soft-deleted redirect.
- `hardDelete()` removes an active or soft-deleted redirect, and throws `SeoNotFoundException` only when the row is missing.
- `create()` for a soft-deleted redirect takes its row, writes the new values, sets `created_at` again, and returns the same ID.
- `create()` for an active redirect that exists throws `SeoCodeAlreadyExistsException`.

The dates of a record, such as `created_at`, are the text that its repository returns. The examples on this page use a
repository in memory with an ISO 8601 text. The PDO repositories return the MySQL `DATETIME`, such as
`2026-09-08 12:00:00`, in the time zone of the database connection and without naming it.

An SEO override follows the same rules. [`redirect-management.php`](../../../examples/redirect-management.php) creates, updates, and resolves other redirects with a repository in memory, without a database.

For SEO overrides, `AdminSeoOverrideCommandService::create(SeoOverride\Management\Command\CreateSeoOverrideCommand)` returns an integer ID, `AdminSeoOverrideQueryService::getActiveForEntity()` returns `AdminSeoOverrideDTO`, and `update(SeoOverride\Management\Command\UpdateSeoOverrideCommand)` returns `void`; query again to observe the updated fields:

```php
use Maatify\Seo\SeoOverride\Management\Command\CreateSeoOverrideCommand as AdminCreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Command\UpdateSeoOverrideCommand as AdminUpdateSeoOverrideCommand;

$overrideId = $adminOverrideCommands->create(new AdminCreateSeoOverrideCommand(
    entityType: 'product',
    entityId: '42',
    languageId: 1,
    metaTitle: 'Manual Product Title | Example Store',
    metaDescription: 'Manual product description supplied by the SEO override workflow.',
)); // int
$override = $adminOverrideQueries->getActiveForEntity('product', '42', 1); // AdminSeoOverrideDTO
$adminOverrideCommands->update(new AdminUpdateSeoOverrideCommand(
    id: $overrideId,
    metaTitle: 'Updated Product Title | Example Store',
    metaDescription: 'Updated product description supplied by the Admin SEO override workflow.',
)); // void
$updatedOverride = $adminOverrideQueries->getById($overrideId);
```

An update replaces both texts. With `null` or a blank text, the page uses its default again. To change only one, pass the stored text of the other one too.

The updated Admin DTO is:

```json
{
  "id": 1,
  "entity_type": "product",
  "entity_id": "42",
  "language_id": 1,
  "meta_title": "Updated Product Title | Example Store",
  "meta_description": "Updated product description supplied by the Admin SEO override workflow.",
  "is_deleted": false,
  "created_at": "2026-09-08T12:00:00+00:00",
  "updated_at": "2026-09-08T12:05:00+00:00",
  "deleted_at": null
}
```

`isDeleted` is derived from `deletedAt !== null`. `MetaGeneratorService` does not consume this Admin DTO: it later queries the active stored row through `SeoOverrideQueryService` and combines it with Host-supplied metadata. The [`seo-override-meta-generation.php`](../../../examples/seo-override-meta-generation.php) example runs Admin create/query/update and then shows the generated metadata.

## Limits of the stored records

A value that does not fit its column, or a text that is not valid UTF-8, throws `SeoInvalidArgumentException`. The commands of the Admin services
check the lengths and UTF-8 only when you pass them to the service, so put the service call inside your `try` too:

| Field | Limit |
|---|---|
| `entityType`, `targetEntityType` | 50 characters |
| `entityId`, `targetEntityId` | 36 characters, enough for a UUID |
| `requestedSlug` | 255 characters |
| `metaTitle` | 255 characters |
| `metaDescription` | 65,535 bytes |
| `languageId` | from 1 to 4,294,967,295 |

A redirect points to one of your entities, not to a free URL: your `HostUrlGeneratorInterface` turns the entity into the
URL. For a target outside your entities, use an entity type of your own, such as `external`, and let your generator look
up its ID.

## List the records

`AdminRedirectListService` and `AdminSeoOverrideListService` give the list of an admin page: with filters, a search, an
order, and pages.

```php
use Maatify\Seo\Redirect\Management\Criteria\AdminRedirectListCriteria;
use Maatify\Seo\Redirect\Management\Repository\Pdo\PdoAdminRedirectListRepository;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectListService;

$redirectList = new AdminRedirectListService(new PdoAdminRedirectListRepository($pdo));

$page = $redirectList->list(new AdminRedirectListCriteria(
    entityType: 'product',
    search: 'widget',
    page: 1,
    perPage: 25,
)); // PageDTO<AdminRedirectDTO>

foreach ($page->items as $redirect) {
    echo $redirect->requestedSlug, "\n";
}
echo $page->page, ' of ', $page->totalPages;
```

| Value | Redirects | SEO overrides |
|---|---|---|
| Filters | `entityType`, `languageId`, `targetEntityType`, `targetEntityId`, `httpStatus` | `entityType`, `entityId`, `languageId` |
| `search` finds a part of | the requested slug | the title or the description |
| `sortBy` | `id`, `created_at`, `requested_slug` | `id`, `created_at`, `updated_at`, `entity_id` |

- Every filter is optional, and a record must match all of them. The search and the entity types ignore upper and lower case, and the IDs do not.
- The newest record comes first. Pass `sortBy` and `sortDirection` (`ASC` or `DESC`) for another order. An unknown value gives the default order.
- A page has 50 records, or `perPage`, up to 200. A page number after the last page gives the first page.
- Soft-deleted records are left out. Pass `includeDeleted: true` for all of them.
- `filtered` counts the records that match, and `total` counts the records without the filters. `hasNext` and `hasPrevious` tell you which links to show.
- A list throws `SeoPersistenceException` when a row on the page has a missing or wrong value. The message names the row.
- To read several pages as one state, for example for a file, use a transaction as in the [backup](#metadata-importexport).
- `SeoBindings` has the services for your container. To read the records from another place, write your own `AdminRedirectListRepositoryInterface` or `AdminSeoOverrideListRepositoryInterface`.

## Redirect resolution

`RedirectManagerService` resolves redirect records independently of entity slug changes. The Host supplies the route values for the current request; SEO returns a `RedirectDecisionDTO` for the Host to apply. SEO does not generate slugs, keep their history, or infer redirects from slug changes. A target URL is returned only when the Host URL generator is configured.

```php
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;

$decision = $redirectManager->resolve(new ResolveRedirectCommand(
    entityType: 'product',
    languageId: 1,
    requestedSlug: 'widget-pro',
    requestedPath: '/products/widget-pro',
));

echo json_encode($decision, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

`requestedPath` is optional. When you give both, the manager first looks for a redirect that is stored under the path, and
then for one that is stored under the slug, so your records may use either form.

The lookup compares case and accents too, so save and look up a value in the same form:

- Decode it once, as most routers do: `/كوب`, not `/%D9%83%D9%88%D8%A8`. An encoded slash is then a normal one, so `/a%2Fb` is `/a/b`.
- Leave out the query and the fragment.
- Choose one form for the slash at the end, for example without it.
- Upper and lower case are different. If your URLs ignore the case, write both values in lower case.

```php
// parse_url() reads /old:80 and //old wrong, because it expects a full URL.
$path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'], 2)[0]);
$path = $path === '/' ? $path : rtrim($path, '/');
```

A visitor can request any text. A blank one, one that is not UTF-8, or one that is too long finds no redirect.

`targetUrl` is `null` without a URL generator, and when your generator returns a blank text because the target has no page now.
A text that is not a full HTTP or HTTPS URL, such as `/new`, throws `SeoInvalidArgumentException`.
Do not send a `301` without a URL. Answer `404`, or `410` when `httpStatus` is `410`.

The manager does not look for loops: a redirect to the same page, or two redirects to each other, are returned as they
are. Comparing `targetUrl` with the requested URL before you send it finds only a redirect to the same page. To prevent a
pair, check when you create a redirect that its target does not redirect back.

The Host owns entity and route lifecycle, decides when to create a redirect record, and sends the returned HTTP status and `Location` response. The runnable [`redirect-management.php`](../../../examples/redirect-management.php) demonstrates Redirect CRUD and resolution without slug lifecycle storage.

## SEO override DTO and resolution

The override command/query services create and retrieve values such as this
serialized `SeoOverrideDTO` from the runnable example:

The example's in-memory repository assigns id `1` and the fixed
`2026-09-08T12:00:00+00:00` created/updated timestamps shown in the result.

```php
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;

$overrideId = $overrideCommands->create(new CreateSeoOverrideCommand(
    entityType: 'product',
    entityId: '42',
    languageId: 1,
    metaTitle: 'Manual Product Title | Example Store',
    metaDescription: 'Manual product description supplied by the SEO override workflow.',
));
$activeOverride = $overrideQueries->getActiveForEntity('product', '42', 1);
echo json_encode($activeOverride, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

```json
{
  "id": 1,
  "entity_type": "product",
  "entity_id": "42",
  "language_id": 1,
  "meta_title": "Manual Product Title | Example Store",
  "meta_description": "Manual product description supplied by the SEO override workflow.",
  "created_at": "2026-09-08T12:00:00+00:00",
  "updated_at": "2026-09-08T12:00:00+00:00",
  "deleted_at": null
}
```

`MetaGeneratorService` queries the active override for the same entity and
language and combines it with Host-supplied defaults. Its full resulting
`MetaTagsDTO` is shown under [metadata orchestration](metadata-overrides.md).

## Admin previews

`SerpPreviewFactory` and `SocialPreviewFactory` take a metadata array, DTO, or
preset and return `SerpPreviewDTO` / `SocialPreviewDTO` data. The following
inputs are copied from the runnable [`admin-previews.php`](../../../examples/admin-previews.php)
example. Its two separately printed DTOs are combined below only to place the
selected fields side by side:

```php
use Maatify\Seo\Preview\Factory\SerpPreviewFactory;
use Maatify\Seo\Preview\Factory\SocialPreviewFactory;

$serpPreview = SerpPreviewFactory::fromArray([
    'title' => 'My Page Title - Example',
    'description' => 'This is the description that will show up in search engine results.',
    'url' => 'https://example.com/my-page',
    'robots' => 'index, follow',
]);
$serpData = $serpPreview->toArray();

$socialPreview = SocialPreviewFactory::fromArray([
    'title' => 'My Social Media Title',
    'description' => 'A catchy description for Facebook, LinkedIn, etc.',
    'url' => 'https://example.com/my-page',
    'image_url' => 'https://example.com/social-share.jpg',
    'site_name' => 'My Example Site',
    'twitter_card' => 'summary_large_image',
]);
$socialData = $socialPreview->toArray();
echo json_encode([
    'serp_preview' => $serpData,
    'social_preview' => $socialData,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

```json
{
  "serp_preview": {
    "title": "My Page Title - Example",
    "description": "This is the description that will show up in search engine results.",
    "url": "https://example.com/my-page",
    "display_url": "example.com/my-page",
    "robots": "index, follow",
    "warnings": [],
    "score": null,
    "status": null
  },
  "social_preview": {
    "title": "My Social Media Title",
    "description": "A catchy description for Facebook, LinkedIn, etc.",
    "image_url": "https://example.com/social-share.jpg",
    "url": "https://example.com/my-page",
    "type": "website",
    "site_name": "My Example Site",
    "twitter_card": "summary_large_image",
    "warnings": []
  }
}
```

These are preview data and warnings for a Host Admin screen to present. They
are not a framework UI, a live search result, or a promise about how an
external service displays the page.

## Metadata import/export

`SeoMetadataExporter` emits a versioned JSON-compatible DTO with `schema_version`,
`exported_at`, and a `data` object containing `seo_overrides`, `redirects`, and
only those SEO-owned sections. The executable [`import-export.php`](../../../examples/import-export.php)
uses these exact inputs, and gives the JSON to the importer three times: as a dry run, as an import, and once more to show the errors of
duplicates. The package has no CSV format.

```php
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;

$seoOverrides = [[
    'entity_type' => 'product',
    'entity_id' => '123',
    'language_id' => 1,
    'meta_title' => 'Custom Product Title',
    'meta_description' => 'A custom description for product 123.',
]];
$redirects = [[
    'entity_type' => 'product',
    'language_id' => 1,
    'requested_slug' => 'old-product-page',
    'target_entity_type' => 'product',
    'target_entity_id' => '123',
    'http_status' => 301,
]];

$exporter = new SeoMetadataExporter();
$exportDto = $exporter->export($seoOverrides, $redirects);
$exportJson = json_encode($exportDto->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$importer = new SeoMetadataImporter(null, null);
$importResult = $importer->importJson($exportJson, true);
echo $exportJson;
echo json_encode($importResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
```

The stable data portion of the executed example's export is:

```json
{
  "schema_version": "2.0",
  "data": {
    "seo_overrides": [{
      "entity_type": "product",
      "entity_id": "123",
      "language_id": 1,
      "meta_title": "Custom Product Title",
      "meta_description": "A custom description for product 123."
    }],
    "redirects": [{
      "entity_type": "product",
      "language_id": 1,
      "requested_slug": "old-product-page",
      "target_entity_type": "product",
      "target_entity_id": "123",
      "http_status": 301
    }]
  }
}
```

`exported_at` is generated at runtime, so its timestamp varies. The same
dry run returns this result:

```json
{
  "created": 2,
  "updated": 0,
  "skipped": 0,
  "failed": 0,
  "errors": [],
  "dry_run": true
}
```

A dry run validates and counts but does not persist, so it needs no repository. It does not find duplicates, neither in the database nor in the
file. It also counts the rows of a kind for which you passed no repository, while a real import skips them. For writes, supply the
package repositories, as the example does with two repositories in memory; the Host still decides when to invoke the import and how
to expose its result.

`export()` throws `SeoInvalidArgumentException` for a row that the import would refuse, so a backup cannot fail only when you
restore it. To back up all records, read them with the [lists](#list-the-records) and pass the rows. The values may be integers or
their text, and a key that is no column of the table throws. The error names the wrong rows with their `id`, 20
at most, for example a `301` without a target. A row that the list cannot read, for example with status `200`, stops earlier, with a
`SeoPersistenceException` that names this one row. Repair or delete these rows, and export again until no error is left.

Read all pages in one transaction, on the connection of the lists and without another open transaction. Otherwise, a record that somebody deletes in the meantime moves the others to another page, and
the backup misses one:

```php
use Maatify\Seo\Redirect\Management\Criteria\AdminRedirectListCriteria;
use Maatify\Seo\SeoOverride\Management\Criteria\AdminSeoOverrideListCriteria;
use Maatify\Seo\SeoOverride\Management\Repository\Pdo\PdoAdminSeoOverrideListRepository;
use Maatify\Seo\SeoOverride\Management\Service\AdminSeoOverrideListService;

// $redirectList is the service from "List the records", and $exporter is the one from above.
$overrideList = new AdminSeoOverrideListService(new PdoAdminSeoOverrideListRepository($pdo));

$readAll = static function (callable $list): array {
    $rows = [];
    $number = 1;
    do {
        $page = $list($number);
        // A page after the last one gives the first page.
        if ($page->page !== $number) {
            throw new RuntimeException('The records changed during the backup. Start it again.');
        }
        foreach ($page->items as $item) {
            $rows[] = array_diff_key($item->jsonSerialize(), ['is_deleted' => true]);
        }
        $number++;
    } while ($page->hasNext);

    return $rows;
};

$pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
$pdo->beginTransaction();
try {
    $redirects = $readAll(static fn(int $number) => $redirectList->list(
        new AdminRedirectListCriteria(includeDeleted: true, page: $number, perPage: 200, sortDirection: 'ASC'),
    ));
    $overrides = $readAll(static fn(int $number) => $overrideList->list(
        new AdminSeoOverrideListCriteria(includeDeleted: true, page: $number, perPage: 200, sortDirection: 'ASC'),
    ));
} finally {
    $pdo->rollBack();
}

$json = $exporter->toJson($exporter->export($overrides, $redirects));
```

The import first checks the form of all rows. When a required value is missing or blank, or a value has a wrong type, it writes nothing and
reports the errors. After that, a row that is refused, for example for a status that is not accepted, a text that is too long, or a duplicate, is
reported in the result, and the import continues. A database error, such as a lost connection, stops it and reaches you. The rows before the error stay written, so when you need all rows or none, run the import in a transaction, and roll back also when the result has failures.

An export keeps the `deleted_at` of its rows. The import counts a row that has
one as `skipped`, so a deleted record does not come back.
