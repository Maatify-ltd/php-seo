# Maatify SEO — Package Reference

This document describes the current repository/package contract for Maatify SEO. It is derived from the current Composer metadata, runtime source, shipped schemas, maintained tests, and CI configuration. It is the single canonical human-readable package reference; it does not establish external Packagist publication, a Stable release, or release readiness.

## Package identity and requirements

- Composer package: **maatify/php-seo**
- PHP: **^8.4**
- Runtime requirements: **ext-ctype**, **ext-filter**, **ext-json**, **ext-pdo**, **ext-xmlwriter**, **maatify/exceptions ^1.0**, **maatify/php-persistence ^1.0**, and through it **ext-pdo_mysql**
- Optional integration: **spatie/schema-org**, suggested for adapting Spatie schema objects
- License: [Maatify Proprietary License](LICENSE), free of charge, with a written authorization from Maatify Ltd. before use
- PSR-4 namespace prefix `Maatify\Seo\` maps to `src/`

The package is standalone and framework-neutral. It has no Laravel, Symfony, Slim, or PHP-DI dependency. It computes SEO values and returns DTOs, arrays, HTML/XML strings, or typed results. It does not own host controllers, routes, HTTP requests or responses, templates, credentials, or application data.

## Architecture boundaries

```text
Source Topology: Multi Capability

Capabilities:
- Metadata
- SeoOverride
- MetadataTransfer
- Redirect
- Page
- Preview
- Social
- Hreflang
- Robots
- Sitemap
- JsonLd
- Validation
- SearchConsole
- MerchantCenter
- IndexNow
- BingWebmaster
```

Each capability is a directory under `src/`, divided by responsibility: for example, `src/Redirect/Repository/Pdo/` or `src/Sitemap/DTO/`. The `Management/` directory inside Redirect and SeoOverride holds their host-facing admin commands, criteria, DTOs, list repositories, and services.

| Capability | Owns | Uses |
| --- | --- | --- |
| Metadata | Page meta tags, canonical URLs, and their HTML output | SeoOverride |
| SeoOverride | Stored per-entity overrides | — |
| MetadataTransfer | Import and export of overrides and redirects | SeoOverride, Redirect |
| Redirect | Stored redirects and redirect decisions | — |
| Page | Page presets, the fluent builder, head rendering, and the page payload | Metadata, Hreflang, JsonLd, Redirect, Robots, Sitemap, Social |
| Preview | Search-result and social previews | Metadata, Page |
| Social | Open Graph and Twitter Card builders | — |
| Hreflang | Hreflang links and tag normalization | — |
| Robots | Robots meta values and robots.txt output | — |
| Sitemap | Sitemap DTOs, generation, and XML output | Hreflang |
| JsonLd | Schema DTOs, JSON-LD builders, and script output | — |
| Validation | SEO, protocol, and Google profile validation and reports | Hreflang, JsonLd, Page, Sitemap, Social |
| SearchConsole | Search Console URL Inspection and Search Analytics mapping | — |
| MerchantCenter | Merchant Center diagnostics mapping | — |
| IndexNow | IndexNow requests and the meaning of their responses | — |
| BingWebmaster | Bing Webmaster report requests and mapping | — |

Four responsibilities are package-wide and sit directly under `src/`: `Common/` for the HTTP URL rule, encoding, and comparison, the PDO settings check, the page of a list, and the Google API error reader that several capabilities share, `Contract/` for Host integration ports, `Exception/` for the SEO exception families and error codes, and `Factory/` for the framework-neutral service bindings. Any capability may use `Common/`, `Contract/`, and `Exception/`.

**SeoBindings** supplies reusable service maps for shared, admin, web, or combined bindings. The host supplies a configured PDO instance and may supply HostUrlGeneratorInterface; a host container can adapt the maps to its own resolution mechanism. This does not couple the package to a specific container.

Services, builders, and renderers return values for the host to use. The host decides how to route requests, emit HTTP responses, render templates, deliver files, and integrate its own entities and application lifecycle.

## Persistence contract

The host supplies a configured **PDO**. It must use `PDO::ERRMODE_EXCEPTION`, the default since PHP 8.0, and must not use `PDO::CASE_UPPER` or `PDO::NULL_TO_STRING`; the repositories throw SeoConfigurationException otherwise. The package ships concrete **PdoRedirectRepository** and **PdoSeoOverrideRepository** implementations in **Maatify\Seo\Redirect\Repository\Pdo** and **Maatify\Seo\SeoOverride\Repository\Pdo**, together with package-owned SQL assets:

| Schema asset | Package-owned table |
| --- | --- |
| [schema/maa_seo_redirects.sql](schema/maa_seo_redirects.sql) | maa_seo_redirects |
| [schema/maa_seo_overrides.sql](schema/maa_seo_overrides.sql) | maa_seo_overrides |

These schemas use MySQL semantics, InnoDB, utf8mb4, and utf8mb4_unicode_ci; entity IDs and requested slugs use utf8mb4_bin, so case and accents count, but spaces at the end do not: `42` and `42 ` are one ID. The repositories operate on these package-owned tables; they do not require Host foreign keys or Host-table joins. Host data remains Host-owned, and the Host does not need to implement a parallel ORM persistence layer. The package uses deleted_at for soft-delete state where applicable; command services expose soft-delete and explicit hard-delete operations.

### Field roles

A generic update never changes the identity of a record.

| Field role | maa_seo_redirects | maa_seo_overrides |
| --- | --- | --- |
| Record ID | id | id |
| Stable identity, unique together | entity_type, language_id, requested_slug | entity_type, entity_id, language_id |
| Business fields that an update changes | target_entity_type, target_entity_id, http_status | meta_title, meta_description |
| Lifecycle fields | created_at, deleted_at | created_at, updated_at, deleted_at |
| Ordering fields | none; lists are sorted by id, newest first, unless the Host asks for another order | none; lists are sorted by id, newest first, unless the Host asks for another order |

- The [limits of the stored records](docs/guides/usage/redirects-and-admin.md#limits-of-the-stored-records) apply to every command that writes.
- To change the identity, delete the record and create another one.
- A soft-deleted record keeps its identity in the unique key. Creating a record with that identity takes the old row: it keeps the ID, gets the new values and the current time as `created_at` (and as `updated_at` of an override), and becomes active. There is no other restore operation.
- A hard delete removes the row, active or soft-deleted.

### Operational read and reporting

This capability is **in scope**, because the package owns persisted records: redirects and SEO overrides.

- **Records with operational value:** which redirects and overrides exist, their targets and texts, and whether they are active or soft-deleted.
- **Public read contracts:** `AdminRedirectListService` and `AdminSeoOverrideListService` for management, with filters, search, order, pages, counts, and deleted records. `AdminRedirectQueryService` and `AdminSeoOverrideQueryService` read one record, or the overrides of one entity. `RedirectManagerService` and `MetaGeneratorService` are the consumer side, and use active records only. `SeoMetadataExporter` writes rows that the Host passes to it.
- **Pages:** the counts and the records are separate queries. They agree only inside a REPEATABLE READ transaction of the Host.
- **Not supported:** time windows and usage numbers. The package does not record how often a redirect is used.
- **Boundary:** the results hold Host IDs as they were saved. Names, permissions, and joins with Host tables belong to the Host.

### Schema delivery

The SQL files are shipped assets for deployment/integration. The package does not claim that a schema is installed automatically. CI uses mysql:8.4.11 as a reproducibility fixture; this is not the package's minimum supported MySQL product version.

See the [integration guide](docs/guides/INTEGRATION_GUIDE.md) for wiring and schema setup.

## Consumer-facing runtime API inventory

The inventory below is organized by capability and namespace. It lists intended Host integration and consumption types from the current source tree, not every autoloadable implementation detail.

### Bindings, Host contracts, and exceptions

- **Maatify\Seo\Factory**: SeoBindings.
- **Maatify\Seo\Contract**: HostUrlGeneratorInterface.
- **Maatify\Seo\Common\DTO**: PageDTO.
- **Maatify\Seo\Exception**: SeoExceptionInterface, SeoInvalidArgumentException, SeoNotFoundException, SeoConflictException, SeoCodeAlreadyExistsException, SeoConfigurationException, SeoPersistenceException, SeoErrorCode.

SeoExceptionInterface extends Throwable. Package exceptions use maatify/exceptions while preserving the existing numeric SEO PHP exception codes through normal getCode() behavior where a numeric SEO code is defined.

The core taxonomy is:

| SEO family | Shared code | Category | Application HTTP status | Safe |
| --- | --- | --- | --- | --- |
| Invalid argument | INVALID_ARGUMENT | VALIDATION | 400 | yes |
| Not found | RESOURCE_NOT_FOUND | NOT_FOUND | 404 | yes |
| Conflict / code already exists | CONFLICT | CONFLICT | 409 | yes |
| Configuration | MAATIFY_ERROR | SYSTEM | 500 | no |
| Persistence: a wrong value in a row, or no valid ID for a new row | MAATIFY_ERROR | SYSTEM | 500 | no |

The numeric codes are constants of `SeoErrorCode`: 1001 empty field, 1002 invalid ID, 1003 invalid HTTP status, 1004 invalid URL, 1005 invalid value, 2001 not found by ID, 2002 not found by its identity, 3001 already exists, 4001 conflict, 5001 configuration, 6001 stored value.

The package converts only a duplicate record into SeoCodeAlreadyExistsException, with the PDOException as its previous exception. Every other database error reaches the Host as PDOException. The admin lists can also throw the exceptions of `maatify/php-persistence`, which do not implement SeoExceptionInterface. The repositories do not start or end a transaction, so the Host can call them inside its own.

Search Console, Merchant Center, IndexNow, and Bing Webmaster exceptions have separate catchable family bases:

- **SearchConsoleException**
  - SearchConsoleInvalidRequestException
  - SearchConsoleMalformedResponseException
  - SearchConsoleTransportException
- **MerchantCenterException**
  - MerchantCenterInvalidRequestException
  - MerchantCenterMalformedResponseException
  - MerchantCenterTransportException
- **IndexNowException**
  - IndexNowInvalidRequestException
  - IndexNowTransportException
- **BingWebmasterException**
  - BingWebmasterInvalidRequestException
  - BingWebmasterMalformedResponseException
  - BingWebmasterTransportException

Provider invalid requests map to **INVALID_ARGUMENT / VALIDATION / 400 / safe**. Malformed provider responses and transport failures map to **MAATIFY_ERROR / SYSTEM / 500 / unsafe**. Each transport exception may also expose its provider response code through the readonly httpStatus property. That property is distinct from the shared application getHttpStatus(): a provider HTTP 403 does not by itself become an application HTTP 403. `isRetryable()` of a transport exception is true only for the provider status 429 or 503, and for Bing also when its error code says that there were too many requests (4 or 5). An exception that the Host transport throws is not wrapped.

**JsonLdBuildException** is a SYSTEM / MAATIFY_ERROR / 500 package exception.

### Metadata

- **Maatify\Seo\Metadata\Command**: GenerateMetaTagsCommand.
- **Maatify\Seo\Metadata\DTO**: MetaTagsDTO, SocialDefaultsDTO.
- **Maatify\Seo\Metadata\Service**: MetaGeneratorService.
- **Maatify\Seo\Metadata\Builder**: CanonicalUrlBuilder.
- **Maatify\Seo\Metadata\Mapper**: MetaTagsHtmlRenderer, OpenGraphHtmlRenderer, TwitterCardHtmlRenderer.

### Redirects and SEO overrides

- **Maatify\Seo\Redirect\Command**: CreateRedirectCommand, UpdateRedirectCommand, ResolveRedirectCommand.
- **Maatify\Seo\Redirect\DTO**: RedirectDTO, RedirectDecisionDTO.
- **Maatify\Seo\Redirect\Repository**: RedirectRepositoryInterface, implemented by Pdo\PdoRedirectRepository.
- **Maatify\Seo\Redirect\Service**: RedirectCommandService, RedirectManagerService, RedirectQueryService.
- **Maatify\Seo\SeoOverride\Command**: CreateSeoOverrideCommand, UpdateSeoOverrideCommand.
- **Maatify\Seo\SeoOverride\DTO**: SeoOverrideDTO.
- **Maatify\Seo\SeoOverride\Repository**: SeoOverrideRepositoryInterface, implemented by Pdo\PdoSeoOverrideRepository.
- **Maatify\Seo\SeoOverride\Service**: SeoOverrideCommandService, SeoOverrideQueryService.

The command and query services operate through the repository contracts. Redirect management independently resolves stored redirect decisions and, when configured with command services, records redirect or gone outcomes; URL generation remains a Host integration. SEO overrides are queried by entity and language, and missing active overrides are reported as not found so the metadata service can retain defaults.

### Admin capabilities

- **Maatify\Seo\Redirect\Management\Command**: CreateAdminRedirectCommand, UpdateAdminRedirectCommand.
- **Maatify\Seo\Redirect\Management\Criteria**: AdminRedirectListCriteria.
- **Maatify\Seo\Redirect\Management\Repository**: AdminRedirectListRepositoryInterface, and PdoAdminRedirectListRepository in its Pdo namespace.
- **Maatify\Seo\Redirect\Management\DTO**: AdminRedirectDTO.
- **Maatify\Seo\Redirect\Management\Service**: AdminRedirectCommandService, AdminRedirectListService, AdminRedirectQueryService.
- **Maatify\Seo\SeoOverride\Management\Command**: CreateSeoOverrideCommand, UpdateSeoOverrideCommand.
- **Maatify\Seo\SeoOverride\Management\Criteria**: AdminSeoOverrideListCriteria.
- **Maatify\Seo\SeoOverride\Management\Repository**: AdminSeoOverrideListRepositoryInterface, and PdoAdminSeoOverrideListRepository in its Pdo namespace.
- **Maatify\Seo\SeoOverride\Management\DTO**: AdminSeoOverrideDTO.
- **Maatify\Seo\SeoOverride\Management\Service**: AdminSeoOverrideCommandService, AdminSeoOverrideListService, AdminSeoOverrideQueryService.
- **Maatify\Seo\MetadataTransfer\DTO**: SeoMetadataExportDTO, SeoMetadataImportResultDTO.
- **Maatify\Seo\MetadataTransfer\Service**: SeoMetadataExporter, SeoMetadataImporter.
- **Maatify\Seo\Preview\DTO**: SerpPreviewDTO, SocialPreviewDTO.
- **Maatify\Seo\Preview\Factory**: SerpPreviewFactory, SocialPreviewFactory.

These types provide admin-oriented domain operations and preview/import/export results. They do not supply an admin UI, controller, or route.

### Page composition

- **Maatify\Seo\Page\Builder**: FluentSeoBuilder.
- **Maatify\Seo\Page\Command**: RenderSeoPageCommand.
- **Maatify\Seo\Page\DTO**: SeoHeadHtmlDTO, SeoPagePayloadDTO, SeoPagePresetOutputDTO.
- **Maatify\Seo\Page\Factory**: SeoPagePresetFactory, EcommerceSeoPresetFactory, ContentSeoPresetFactory, LocalBusinessSeoPresetFactory.
- **Maatify\Seo\Page\Mapper**: SeoHeadHtmlRenderer.
- **Maatify\Seo\Page\Service**: SeoPageRenderService.

### Hreflang

- **Maatify\Seo\Hreflang\Builder**: HreflangLinkBuilder.
- **Maatify\Seo\Hreflang\DTO**: HreflangLinkDTO.
- **Maatify\Seo\Hreflang\Mapper**: HreflangLinkRenderer.

Lexical shape checks or normalization do not prove membership in an ISO registry. The current Hreflang boundary does not imply ISO 639 registry membership; that remains tied to a separately versioned standards-data contract.

### Social metadata

- **Maatify\Seo\Social\Builder**: OpenGraphBuilder, TwitterCardBuilder, SocialPreviewBuilder.
- **Maatify\Seo\Social\Factory**: SocialImageFactory.
- **Maatify\Seo\Social\ValueObject**: SocialMetaTag, SocialMetaCollection, SocialMetaRenderOutput, SocialImage, SocialAudio, SocialVideo.

The package generates Open Graph and Twitter Card compatibility output. Open Graph behavior has been source-reviewed where documented. Twitter/X provider conformance was not source-verified; the presence of builders or renderers does not establish provider conformance.

### Robots and sitemaps

- **Maatify\Seo\Robots\Builder**: MetaRobotsBuilder.
- **Maatify\Seo\Robots\DTO**: RobotsRuleDTO, RobotsTxtDTO.
- **Maatify\Seo\Robots\Mapper**: RobotsTxtRenderer.
- **Maatify\Seo\Sitemap\DTO**: SitemapAlternateUrlDTO, SitemapGenerationResultDTO, SitemapImageDTO, SitemapIndexEntryDTO, SitemapNewsDTO, SitemapUrlDTO, SitemapVideoDTO.
- **Maatify\Seo\Sitemap\Mapper**: SitemapIndexXmlStringRenderer, SitemapXmlStringRenderer.
- **Maatify\Seo\Sitemap\Service**: SitemapGeneratorService.

Rendering produces strings; the Host chooses delivery and response behavior. Sitemap protocol and named Google profile validators are separate from generic generation.

### JSON-LD and Schema.org-oriented generation

- **Maatify\Seo\JsonLd\DTO**: BreadcrumbItemDTO, BreadcrumbListDTO, BreadcrumbSchemaDTO, GenericSchemaDTO, JsonLdSchemaDTO, OrganizationSchemaDTO, ProductSchemaDTO, WebPageSchemaDTO, WebsiteSchemaDTO.
- **Maatify\Seo\JsonLd\Enum**: EventAttendanceModeEnum, EventStatusTypeEnum, FulfillmentTypeEnum, ItemAvailabilityEnum, MerchantReturnEnum, OfferItemConditionEnum, RefundTypeEnum, ReturnFeesEnum, ReturnLabelSourceEnum, ReturnMethodEnum, TierBenefitEnum.
- **Maatify\Seo\JsonLd\Service**: SchemaGeneratorService.
- **Maatify\Seo\JsonLd\Mapper**: JsonLdScriptRenderer.
- **Maatify\Seo\JsonLd\Exception**: JsonLdBuildException.
- **Maatify\Seo\JsonLd\Adapter\Spatie**: SpatieSchemaAdapter. The Spatie dependency is optional and only needed when using this integration.

The **Maatify\Seo\JsonLd\Builder** namespace contains JsonLdBuilderInterface, AbstractJsonLdBuilder, and the concrete builders:

AboutPageJsonLdBuilder, AggregateOfferJsonLdBuilder, AggregateRatingJsonLdBuilder, ArticleJsonLdBuilder, AudioObjectJsonLdBuilder, BookJsonLdBuilder, BreadcrumbJsonLdBuilder, CollectionPageJsonLdBuilder, ContactPageJsonLdBuilder, CourseJsonLdBuilder, DatasetJsonLdBuilder, DiscussionForumPostingJsonLdBuilder, EmployerAggregateRatingJsonLdBuilder, EventJsonLdBuilder, FAQPageJsonLdBuilder, HowToJsonLdBuilder, ImageObjectJsonLdBuilder, ItemListJsonLdBuilder, JobPostingJsonLdBuilder, LocalBusinessJsonLdBuilder, MathSolverJsonLdBuilder, MemberProgramJsonLdBuilder, MerchantReturnPolicyJsonLdBuilder, MovieJsonLdBuilder, MusicAlbumJsonLdBuilder, OfferJsonLdBuilder, OrganizationJsonLdBuilder, PersonJsonLdBuilder, ProductGroupJsonLdBuilder, ProductJsonLdBuilder, ProfilePageJsonLdBuilder, QAPageJsonLdBuilder, QuizJsonLdBuilder, RecipeJsonLdBuilder, ReviewJsonLdBuilder, SearchResultsPageJsonLdBuilder, ServiceJsonLdBuilder, ShippingServiceJsonLdBuilder, SoftwareApplicationJsonLdBuilder, VacationRentalJsonLdBuilder, VideoObjectJsonLdBuilder, WebPageJsonLdBuilder, and WebSiteJsonLdBuilder.

Builders construct Schema.org-oriented output. Generation does not establish complete Schema.org validation or Google Rich Results or Merchant eligibility.

### SEO validation

- **Maatify\Seo\Validation\Service**: SeoMetaValidator, JsonLdSemanticValidator, SeoValidationScoreCalculator, GoogleCanonicalValidator, GoogleHreflangClusterValidator, GoogleImageSitemapValidator, GoogleNewsSitemapValidator, GoogleRobotsMetaValidator, GoogleRobotsTxtValidator, GoogleSitemapValidator, GoogleVideoSitemapValidator, OpenGraphProtocolValidator, Rfc9309RobotsValidator, SitemapProtocolValidator.
- **Maatify\Seo\Validation\Builder**: SeoValidationReportBuilder, SeoValidationBatchReportBuilder.
- **Maatify\Seo\Validation\Config**: SeoValidationPreset.
- **Maatify\Seo\Validation\Mapper**: SeoValidationReportExporter, SeoValidationBatchReportExporter.
- **Maatify\Seo\Validation\DTO** (results and reports): SeoCompanionDiagnosticDTO, SeoCompanionValidationResultDTO, SeoDiagnosticTargetDTO, SeoValidationBatchReportDTO, SeoValidationContextDTO, SeoValidationIssueDTO, SeoValidationReportDTO, SeoValidationResultDTO, SeoValidationScoreDTO.
- **Maatify\Seo\Validation\DTO** (validation inputs): RobotsMetaValidationInputDTO, RobotsTxtValidationInputDTO, HreflangValidationClusterDTO, HreflangValidationLinkDTO, HreflangValidationPageDTO, SitemapImageValidationInputDTO, SitemapIndexEntryValidationInputDTO, SitemapNewsValidationInputDTO, SitemapUrlValidationInputDTO, SitemapValidationDocumentDTO, SitemapValidationLocationDTO, SitemapVideoValidationInputDTO.

JsonLdSemanticValidator and SeoMetaValidator use structural checks and scoped structural and property-range semantic validation for Product, Offer, AggregateOffer, and ProductGroup. This is not complete Schema.org semantic or lexical proof. In every typed node they also check the format of prices, priceCurrency, and the common date properties, and that ratingValue is inside its scale. In the current URL, ItemAvailability, and OfferItemCondition property-range boundaries, non-empty strings remain accepted representations; URL grammar, enumeration membership, provider-vocabulary lookup, reachability, and DNS/network checks are not thereby performed. Unknown extension properties and valid out-of-scope types or relationship targets are not rejected solely for being outside the fixed deep-validation catalog.

This layer does not claim complete Schema.org coverage, required-property completeness, or provider eligibility. Google required/recommended properties are not a provider-eligibility profile in this validator. Merchant eligibility remains a separate capability, and a complete provider capability matrix belongs to a separately approved, date-stamped contract.

### External-provider capabilities

**Search Console** types live under **Maatify\Seo\SearchConsole**:

- URL Inspection: SearchConsoleInspectionService, SearchConsoleTransportInterface, SearchConsoleResponseMapper.
- Search Analytics: SearchConsoleAnalyticsService, SearchConsoleAnalyticsTransportInterface, SearchConsoleAnalyticsResponseMapper, SearchConsoleAnalyticsCriteria, SearchConsoleAnalyticsFilterCriteria, SearchConsoleAnalyticsResultDTO, SearchConsoleAnalyticsRowDTO.
- URL Inspection criteria and transport/result DTOs: SearchConsoleInspectionCriteria, SearchConsoleTransportResponseDTO, SearchConsoleInspectionResultDTO, SearchConsoleIndexStatusResultDTO, SearchConsoleRichResultsResultDTO, SearchConsoleRichResultItemDTO, SearchConsoleRichResultIssueDTO, SearchConsoleDetectedItemDTO.
- Exceptions: SearchConsoleException and its invalid-request, malformed-response, and transport subclasses.

This optional boundary maps URL Inspection and Search Analytics API results. URL Inspection is not a live page fetch or a replacement for the Rich Results Test. The Host supplies HTTP and OAuth behavior and credentials; the package transport interface does not make network calls or provide retries, persistence, queues, or scheduling. Missing rich-results data remains null rather than becoming a passing verdict, and unknown provider values are preserved.

**Merchant Center** types live under **Maatify\Seo\MerchantCenter**:

- Service and transport boundary: MerchantCenterDiagnosticsService, MerchantCenterTransportInterface, MerchantCenterResponseMapper.
- Criteria and transport/result DTOs: MerchantCenterProductCriteria, MerchantCenterAggregateCriteria, MerchantCenterTransportResponseDTO, MerchantCenterProductStatusResultDTO, MerchantCenterAggregateStatusListResultDTO, MerchantCenterAggregateStatusResultDTO, MerchantCenterAggregateStatisticsDTO, MerchantCenterAggregateIssueDTO, MerchantCenterDestinationStatusDTO, MerchantCenterItemIssueDTO.
- Exceptions: MerchantCenterException and its invalid-request, malformed-response, and transport subclasses.

This boundary maps product and aggregate product-status diagnostics from already-decoded provider response data. The Host supplies HTTP, OAuth, and credential handling. Provider results remain separate from core SEO validation; unknown provider values are preserved, missing values remain null or empty as modeled, except that a missing counter in the aggregate `stats` is `"0"`, and no synthetic overall eligibility verdict is derived. No retry behavior is promised.

**IndexNow** types live under **Maatify\Seo\IndexNow**: IndexNowService, IndexNowTransportInterface, IndexNowRequestDTO, IndexNowResultDTO, IndexNowException, and its invalid-request and transport subclasses. The service checks and encodes the URLs and the key, builds the request, and maps the HTTP status. The Host sends the request and publishes the key file. An accepted request does not mean that a page is indexed.

**Bing Webmaster** types live under **Maatify\Seo\BingWebmaster**:

- Service and transport boundary: BingWebmasterReportService, BingWebmasterTransportInterface, BingWebmasterResponseMapper.
- Request/transport/result DTOs: BingWebmasterRequestDTO, BingWebmasterTransportResponseDTO, BingWebmasterSearchStatsDTO, BingWebmasterTrafficStatsDTO, BingWebmasterCrawlStatsDTO, BingWebmasterCrawlIssueDTO, and the enum BingWebmasterCrawlIssueEnum.
- Exceptions: BingWebmasterException and its invalid-request, malformed-response, and transport subclasses.

This boundary only reads. The Host supplies HTTP and the API key or OAuth token, which the package never holds. Every field in the JSON samples of Microsoft is required. `ConnectionTimeout` and `DnsFailures` are null when they are missing. An unknown crawl problem stays in the number that Bing sent. A click position of -1 is read as null.

**Provider verification status**

The package owns the provider requests and the mapping of the responses to its DTOs and exceptions, so External Provider Verification applies to every boundary below.

| Boundary | Provider contract | Deterministic verification | Controlled live verification |
| --- | --- | --- | --- |
| Search Console | URL Inspection API v1, `urlInspection.index.inspect` | tests/Phase22SearchConsoleExternalVerificationTest.php and tests/SearchConsoleProviderFixtureTest.php | `MATCH` for the response mapping in three read-only scenarios (2026-12-26) |
| Search Console | Search Analytics API v3, `searchanalytics.query` | tests/SearchConsoleAnalyticsTest.php | `MATCH` for the request fields and the response mapping in four read-only scenarios (2026-12-28) |
| IndexNow | IndexNow protocol, `POST /indexnow` | tests/IndexNowTest.php | `MATCH` for one accepted submission with status 202 (2026-12-28) |
| Bing Webmaster | Bing Webmaster API, JSON, `GetQueryStats`, `GetPageStats`, `GetRankAndTrafficStats`, `GetCrawlStats`, and `GetCrawlIssues` | tests/BingWebmasterReportsTest.php | `MATCH` for the request and response shapes of five reports of two sites, and for a wrong key (2026-12-28). The meaning of a click position of -1 was corrected after it. OAuth is outstanding |
| Merchant Center | Merchant API v1, `products.get` and `aggregateProductStatuses.list` | tests/Phase23MerchantCenterEligibilityDiagnosticsTest.php and tests/MerchantCenterProviderFixtureTest.php | `MATCH` for the response mapping of one disapproved product and one empty aggregate list in a test account (2026-12-27); a non-empty aggregate list is outstanding |

- **Fixtures:** The payloads in the Phase22 and Phase23 tests and in the provider examples are classified as `SYNTHETIC_CONTRACT_CASE`. They use placeholder identifiers such as `example.com` and `accounts/123`, and no captured provider response is recorded for them (`contains_real_secrets = false`).
- **Search Console live check (2026-12-26):** Three read-only requests on one Domain property covered an indexed page, a URL unknown to Google, and an indexed page with product rich results. The service and mapper at revision `01b1340` accepted the three response shapes, and no required field was missing. A URL unknown to Google came without `lastCrawlTime`, both canonicals, `crawledAs`, and `referringUrls`, and only the page with rich results had `richResultsResult`. None of the three had `sitemap`. The sanitized responses are in tests/Fixtures/SearchConsole/url-inspection.json, classified as `REAL_PROVIDER_CAPTURE` with their provenance and limits. The requests were sent from Google APIs Explorer, so they prove nothing about a Host transport, error responses, or other rich result types.
- **Search Analytics live check (2026-12-28):** Four read-only requests on one Domain property covered recent days, hours, pages with two filters, and a filter that matches nothing. Google accepted every request field that the package sends, and the service and mapper at revision `0272f78` accept the four response shapes. Google spelled the metadata `firstIncompleteDate` and `firstIncompleteHour`. A report without results had no `rows` field, only `responseAggregationType`, and a row without clicks still had `clicks` and `ctr` with the value 0. The sanitized responses are in tests/Fixtures/SearchConsole/search-analytics.json, classified as `REAL_PROVIDER_CAPTURE` with their provenance and limits. The requests were sent from Google APIs Explorer, so they prove nothing about a Host transport, error responses, or the dimensions, types, filter operators, and other values that were not requested.
- **Facebook sharing live check (2026-12-28):** The Sharing Debugger read one product page that `EcommerceSeoPresetFactory::productDetail()` wrote at revision `b7616ca`. It showed the title, description, first image, and image text, with `fb:app_id` as the only warning. The server log shows that Facebook also loaded the second image, and asked for the page with `fb_locale=en_US`, the locale in `og:locale:alternate`. The tool does not show the `product:*` tags, so no catalog tag was checked. The check covers one page and one alternate locale, and no translated preview.
- **Link preview live check (2026-12-28):** With the authorization of the site owner, the Android apps of WhatsApp, LinkedIn, Telegram, and X received the link of a temporary page. `FluentSeoBuilder` wrote its head at revision `df8882f`, with different texts and images in the Open Graph and X tags, and `noindex`. WhatsApp showed the Open Graph title, description, and image. LinkedIn showed the Open Graph title, a small image, and the domain in a new post before posting, without a description. Telegram showed the title, description, and image of the X tags, and the name from `og:site_name`. The X tags came after the Open Graph tags, and the other order was not tested. A second page without Open Graph tags, which were removed from the output for this check, had the same preview in Telegram, with the domain as the name. X showed no preview in a new post before posting: the server log shows that `Twitterbot` read the page and did not load its image. The reason is unknown, and `noindex` was not ruled out. No post was published in this check. Both pages were then deleted. The check covers one image size.
- **Second link preview live check (2026-12-28):** With the same authorization, three temporary pages with heads from `SeoPagePresetFactory` at revision `7f02248` were checked, and then deleted. In Telegram for Mac, a page with only Open Graph tags showed their title, description, and site name, and a small image. A page with different X tags before the Open Graph tags showed the title, description, and large image of the X tags. In the first check, in the Android app, they came after the Open Graph tags, so Telegram used the X tags in both orders. For these two pages, the X tags of the preset were removed, or replaced by hand-written ones at the top. On the website of X, a published post showed a card with the large image, the title, and the domain, without a description. Its page had no `noindex` for X, and the server log shows that `Twitterbot` loaded the page and the image. A page with `noindex` in a published post was not tested.
- **Pinterest live check (2026-12-29):** With the authorization of the site owner, four temporary pages written at revision `e620d49` were saved as Pins to a private board on December 28, and looked at a day later on the website of Pinterest. The Pin of a page whose only recipe data was the JSON-LD of `RecipeJsonLdBuilder` showed the total time, the servings, and the ingredients. It also showed diet labels that the page did not hold. The Pins of three product pages (`SeoPagePresetFactory::product()` with a sale price, the same with `useSalePrice`, and one with `og:type` `website`, so that only JSON-LD held the product) showed the title and description, and no price. Pinterest shows product data only under its merchant guidelines, and the pages sold nothing, so which price it reads stays open. Article Pins, the other product tags of the `pinterest` key, and `nopin` were not tested.
- **Merchant Center live check (2026-12-27):** Requests in a Merchant Center test account read one placeholder product without an image, and the aggregate statuses of the account. The service and mapper at revision `1ece81e` accepted both response shapes, and no required field was missing. The product was disapproved in one country: Google left out `approvedCountries` and `pendingCountries`, and one of its two issues came without `attribute`. The product issues had the `resolution` value `merchant_action` in lowercase; the mapper passes this value on unchanged. The aggregate list came back as an empty object, also about 20 minutes after the product was added. The sanitized responses are in tests/Fixtures/MerchantCenter/merchant-api.json, classified as `REAL_PROVIDER_CAPTURE` with their provenance and limits. The requests were sent from Google APIs Explorer, so they prove nothing about a Host transport or a live account.
- **Documentation check (2026-12-25):** The names and JSON types of the fields read by both mappers match the official Google references for the [URL Inspection method](https://developers.google.com/webmaster-tools/v1/urlInspection.index/inspect) and its [result](https://developers.google.com/webmaster-tools/v1/urlInspection.index/UrlInspectionResult), [products](https://developers.google.com/merchant/api/reference/rest/products_v1/accounts.products), [aggregate product statuses](https://developers.google.com/merchant/api/reference/rest/issueresolution_v1/accounts.aggregateProductStatuses), and their [list method](https://developers.google.com/merchant/api/reference/rest/issueresolution_v1/accounts.aggregateProductStatuses/list). This is a documentation comparison, not an observed provider response.
- **Documentation check (2026-12-28):** The Search Analytics request and response fields match the [Google reference](https://developers.google.com/webmaster-tools/v1/searchanalytics/query) and the public API definition of Google (revision `20261216`). The two spell the fields of `metadata` differently, `first_incomplete_date` and `firstIncompleteDate`, so the mapper reads both. The IndexNow request, key rules, and status codes match the [IndexNow documentation](https://www.indexnow.org/documentation). The payloads written in tests/SearchConsoleAnalyticsTest.php and tests/IndexNowTest.php are `SYNTHETIC_CONTRACT_CASE`.
- **Bing Webmaster documentation check (2026-12-28):** The method names, address, fields, crawl problems, and error codes match the [API reference](https://learn.microsoft.com/en-us/dotnet/api/microsoft.bing.webmaster.api.interfaces.iwebmasterapi) and the [protocol page](https://learn.microsoft.com/en-us/bingwebmaster/api-protocols) of Microsoft. The sample responses in tests/BingWebmasterReportsTest.php are `OFFICIAL_PROVIDER_EXAMPLE`, and its other payloads and those of the example are `SYNTHETIC_CONTRACT_CASE`. The `CrawlStats` type also lists `ConnectionTimeout` and `DnsFailures`, which its sample does not have, so both are optional. Microsoft does not say whether the other fields are always present, or what a position is when nobody clicked.
- **Bing Webmaster live check (2026-12-28):** With the authorization of the owner, read-only requests with an API key to `ssl.bing.com` covered the five reports of one site with data and one without. The service and mapper at revision `81a7ce1` accepted every report, and no field was missing, including `ConnectionTimeout` and `DnsFailures`. Dates came without a time zone, at midnight UTC. The query and page reports had one row per name and week. `AvgClickPosition` was -1 in every row, also in rows with clicks, so the mapper now reads -1 as null. For the site without data, the query, page, and crawl problem reports were an empty list. Its traffic and crawl statistics still had rows. The crawl problem list had exactly 2,000 rows, all with `HttpCode` 301 and the flag 1. A wrong key gave status 400 with `ErrorCode` 3. No response was kept. The check covers no OAuth token, no other crawl problem, and no other error.
- **Why live verification matters:** The mappers reject a response that lacks a field they require, but the Google references do not say whether every such field is always present. An example is the `items` list of each Search Console detected item. A real response shows whether Google sends them in the scenario it covers; it cannot prove that they are always present. An aggregate status with a zero count is still unobserved: the mapper reads a missing count in `stats` as `"0"`, because JSON APIs based on Protocol Buffers [can omit fields that hold default values](https://protobuf.dev/programming-guides/json/), but it is not confirmed that Google omits it.
- **IndexNow live check (2026-12-28):** With the authorization of the site owner, the service at revision `8415bd0` submitted one published page, with an encoded non-ASCII path, to `api.indexnow.org` through the cURL transport of the guide, with a longer timeout. The response was status 202 with an empty body, and the service returned `is_key_pending = true`. The server log shows that `bingbot` read the root key file two seconds later; the reverse and forward DNS of its address match `search.msn.com`. The temporary key file was then deleted. The check covers no status 200, error response, `keyLocation`, or list of several URLs, and does not show that the key was confirmed or the page was indexed.
- **What stays open:** No Bing Webmaster request with OAuth was sent, and no crawl problem except `Code301` and no error except `InvalidApiKey` was seen in a live response. No IndexNow status 200, error response, `keyLocation`, or list of several URLs was checked against the live service. No aggregate status with `stats` or issues, no page token, and no provider error mapping was checked against a real Merchant Center response. The Merchant Center cases need an account whose aggregate statuses are filled, OAuth credentials, and authorization for that account and scenario.

Baseline CI does not call a provider. Repeat the affected checks when a provider changes one of these contracts or the package changes its mapping.

### Implementation-only details

The runtime contains supporting types that are not presented here as consumer contracts: types marked `@internal` (such as SitemapCanonicalXmlWriter, HreflangTagNormalizer, the validation support classes, and DomainSeoPresetFactoryHelper), the traits in `JsonLd/Builder/Concerns/`, and JsonLdBuilderTrait. The JSON-LD interface and abstract/concrete builders are the documented builder extension and consumption surface; implementation traits and helper mechanics are not primary API.

## MetaGeneratorService behavior

**MetaGeneratorService** constructs host-agnostic metadata from Host-provided defaults and active SEO overrides. The detailed [MetaGeneratorService contract](docs/SEO/library/META_GENERATOR_SERVICE_CONTRACT.md) is the current resolved behavior, not an unresolved Phase decision.

- The default title is trimmed. A null or blank trimmed default description becomes null; otherwise the trimmed value is used.
- Active title and description overrides are applied independently. Null or blank trimmed override values do not clear defaults; non-blank values replace only their corresponding default.
- A missing active override represented by SeoNotFoundException leaves defaults in place. Other override lookup failures propagate.
- Canonical precedence is: non-blank explicit command canonical, then the value returned by optional HostUrlGeneratorInterface, then null. An explicit usable canonical short-circuits the Host URL generator. Both URLs are trimmed, and a blank Host-generated one becomes null. A URL that is not an absolute HTTP or HTTPS URL throws `SeoInvalidArgumentException`, without a fallback.
- The service trims robots only; it does not apply additional robots normalization.
- It mirrors final title/description into the current Open Graph and Twitter title/description fields and the final canonical into Open Graph URL and canonical URL. Open Graph type/image and Twitter card/image come from the optional `social` argument, a `SocialDefaultsDTO`, and are null without it.

## Redirects and SEO overrides

Redirect and SEO-override command/query services depend on repository interfaces. The package ships corresponding PDO repositories. Their state is stored in the package-owned tables, with soft-delete-aware queries and explicit hard-delete operations where exposed.

RedirectManagerService resolves the package's redirect decision from a ResolveRedirectCommand and may record permanent (301), temporary (302 or 307), or gone (410) redirect data when the relevant command service is configured. It returns domain results; selecting an HTTP status or emitting a response remains Host work.

Redirect records are independent SEO data: recording or resolving a redirect does not depend on recording a slug change. The Host decides when to create a redirect and applies the returned decision to its HTTP response.

The Host owns entity and route lifecycle, including slug generation, normalization, uniqueness, current values, history, and old-slug lookup. SEO does not require a Slug library or store slug lifecycle data. `HostUrlGeneratorInterface` is an SEO-owned Host port: a Host may use its own routing and data, a framework router, an optional Slug library, or an adapter to generate entity URLs. SEO may pass a Host-provided slug to that port as an input; any connection between SEO and a separate Slug library belongs to the Host or adapter.

SEO override lookup is scoped by entity and language; the resulting active override is consumed field-by-field by MetaGeneratorService. The Host continues to own its entities, identity model, and application data.

## Structured-data, canonical, and provider boundaries

The exact structured-data validation wording is **scoped structural and property-range semantic validation** for Product, Offer, AggregateOffer, and ProductGroup. The implementation does not claim complete Schema.org validation. Lexical acceptance is not proof that a value belongs to a standards registry, enumeration, or provider vocabulary.

Canonical and hreflang generation or lexical validation does not prove ISO 639 registry membership. Standards-data membership is a separately versioned standards-data contract. Provider-specific eligibility is also distinct: Google required/recommended properties and Merchant eligibility are not inferred by generic JSON-LD generation or the scoped semantic validator.

Open Graph behavior is source-reviewed where documented. Twitter/X provider conformance was not source-verified. External-provider capabilities are limited to their typed, documented request/response boundaries; they do not promise network retries or guarantee provider outcomes.

## Verification represented by current CI

The repository's CI configuration includes:

- Standalone verification on PHP 8.4, 8.5, and 8.6.
- PHPStan level max over src, tests, examples, consumer-harness, and scripts, dependency resolution, lowest-dependency verification on minimum PHP, strict Composer validation, and platform requirement checks.
- Composer security audit with abandoned-package failures and workflow lint.
- Real MySQL persistence Integration with PHP 8.4/current dependencies, PHP 8.6/current dependencies, and PHP 8.4/lowest dependencies.
- Package archive check, which also reads the documents of a prepared version.
- Consumer Verification Harness on PHP 8.4 and PHP 8.6. It installs through a staged Composer path repository, loads the consumer's production autoloader, and runs the MySQL workflow from a separate consumer root.

The staged path repository proves package-consumer behavior; it does not prove external Packagist publication. mysql:8.4.11 is the CI reproducibility fixture, not a minimum-product compatibility claim. The required terminal status is CI Gate. Configured gates alone do not establish that a current workflow run has passed or that the package is Stable or release-ready.

## Further documentation

- [Usage guide](docs/guides/USAGE_GUIDE.md) — feature-oriented examples and output boundaries.
- [Integration guide](docs/guides/INTEGRATION_GUIDE.md) — Host wiring, PDO, and schemas.
- [MetaGeneratorService contract](docs/SEO/library/META_GENERATOR_SERVICE_CONTRACT.md) — resolved override, canonical, and output behavior.
- [Structured data architecture](docs/SEO/library/STRUCTURED_DATA_ARCHITECTURE.md) — JSON-LD composition and scoped validation.
- [CI operations](https://github.com/Maatify-ltd/php-seo/blob/main/docs/CI.md) — local commands and configured workflow gates.
