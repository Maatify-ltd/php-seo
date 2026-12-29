# SEO Metadata Validation

[Back to the usage guide](../USAGE_GUIDE.md)

The `SeoMetaValidator` allows you to audit generated SEO metadata to verify that essential tags and formats are correctly configured. Pass it a `FluentSeoBuilder`, the result of a page preset, the payload of `SeoPageRenderService`, a `MetaTagsDTO`, or an array with the same values. The schemas of the page are checked too. Pass the object itself. The array form of a preset result or a payload does not work, because its values are one level deeper; only that of a `MetaTagsDTO` does:

```php
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

$page = (new FluentSeoBuilder())->title('Shoes')->canonical('https://example.com/shoes');

foreach (SeoMetaValidator::validate($page)->issues as $issue) {
    echo "{$issue->severity}: {$issue->message}\n";
}
```

```text
warning: Title is shorter than the recommended length.
warning: Meta description is recommended.
warning: og:description is recommended when OpenGraph data is provided.
warning: og:image is recommended when OpenGraph data is provided.
warning: Twitter description is recommended when Twitter data is provided.
```

It does not output HTML or throw exceptions for bad SEO data; instead, it returns an aggregated `SeoValidationResultDTO`. This is extremely useful for pre-flight checks, automated tests, or admin dashboard warnings.

The validator natively covers:
* **Title:** Presence, minimum length, maximum length, in characters.
* **Description:** Presence, minimum length, maximum length, in characters.
* **Canonical:** Presence (optional), and absolute HTTP or HTTPS URL format. Non-ASCII URLs are accepted.
* **Robots:** Conflicts between `index` and `noindex` or between `follow` and `nofollow`, where `none` means `noindex, nofollow` and `all` means `index, follow`, and directives that Google does not document, such as the typo `noidex`. A limit without a valid value, such as `max-snippet:abc`, is `robots_invalid_value` / warning. It checks the tag of each crawler from `crawlerRobots` alone, where it also knows the AI rules of Bing. It reports a rule that [Yandex or Seznam](regional-search-engines.md) may not follow, and `index` or `follow` for `googlebot` that has [no effect](robots.md).
* **OpenGraph Missing Fields:** Validates `og:title`, `og:description`, and `og:image` are provided when an OpenGraph context is requested, and that `og:url` and `og:image` are absolute HTTP or HTTPS URLs. A locale that is not a language and a country, such as `ar-EG` in place of `ar_EG`, is `invalid_og_locale` / warning.
  The `openGraph` value can be an `OpenGraphBuilder`, and `twitter` a `TwitterCardBuilder`. Both also accept a `SocialMetaCollection`,
  a `SocialMetaRenderOutput`, a `SocialPreviewBuilder`, and a list of tags with `name` or `property` and `content`, as `toArray()` of the builders returns.
  It also reports an SVG image, a small Open Graph image, and an unknown Twitter card; see [the codes](protocol-and-provider-checks.md).
* **Twitter Missing Fields:** Validates `card`, `title`, and `description` are provided when a Twitter context is requested, and that the image is an absolute HTTP or HTTPS URL.
* **JSON-LD context:** Reports a schema without `@context` as `json_ld_missing_context` / error, and one whose context is not
  Schema.org as `json_ld_unknown_context` / warning. Search engines cannot read the names in such a schema.
* **JSON-LD structural validation:** Checks JSON-LD nodes and numeric node lists,
  including `@graph` wrappers and recursive graph nodes, while preserving
  deterministic issue fields.
* **JSON-LD scoped validation:** Performs scoped structural and property-range semantic
  validation only for `Product`, `Offer`, `AggregateOffer`, and `ProductGroup`.
  `ProductGroup` also gets the checks of `Product`, and `AggregateOffer` those of `Offer`.
  JSON-LD can be supplied through the existing `jsonLd`, `json_ld`, `schema`, or
  `schemas` aliases, as one schema or a list. A schema is an array, a
  `JsonLdSchemaDTO`, or a JSON-LD builder.
* **JSON-LD values:** In every typed node, checks that prices are plain numbers such as
  `19.99`, that `priceCurrency` is a three-letter code such as `USD`, and that dates such as
  `datePublished`, `startDate`, and `priceValidUntil` are text in the ISO 8601 format, or a year. In a rating,
  checks that `ratingValue` is inside its scale, which is 1 to 5 by default. A `contentRating`
  is a label such as `PG-13`, and a `certificationRating` a class such as `A+`, so they are not
  checked, and neither is a value inside `@value`. An empty price or currency is an error, and another
  blank text, such as an empty `name`, is `json_ld_blank_value` / warning.

A score of 100 means that these checks found nothing. It does not prove that the page is
complete or that Google will show a rich result. For example, the validator does not know
whether a `@type` exists in Schema.org. In the current property-range boundaries, non-empty
strings for `URL`, `ItemAvailability`, or `OfferItemCondition` remain accepted
representations; URL grammar, enumeration membership, provider-vocabulary
lookup, reachability, and DNS/network checks are not performed. Google
required/recommended properties are not implemented as an eligibility profile, and
Merchant eligibility remains a separate provider boundary.

> **Note:** The validator expects data in an array or object format, typically generated before final HTML string rendering. A `SeoHeadHtmlDTO` holds only HTML, so it is rejected. Invalid `$options` configuration (such as passing a string where an integer is expected) will throw a `SeoInvalidArgumentException`. Normal SEO warnings and errors *do not* throw exceptions.

## Basic Validation

```php
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;
use Maatify\Seo\Validation\Mapper\SeoValidationReportExporter;

$pageMetadata = [
    'title' => 'SEO Validation Example Page',
    'description' => 'Short example description.',
    'canonical' => 'https://example.com/guides/seo-validation',
    'robots' => 'index,follow',
    'openGraph' => [
        'title' => 'SEO Validation Example Page',
        'description' => 'A representative OpenGraph description for this example page.',
        'image' => 'https://cdn.example.com/images/seo-validation.jpg',
    ],
    'twitter' => [
        'card' => 'summary_large_image',
        'title' => 'SEO Validation Example Page',
        'description' => 'A representative Twitter description for this example page.',
    ],
];

$report = SeoValidationReportBuilder::build(
    meta: $pageMetadata,
    context: [
        'page' => 'https://example.com/guides/seo-validation',
        'source' => 'standalone usage example',
    ],
);
$markdown = SeoValidationReportExporter::toMarkdown($report);
echo $markdown;
```

The report is Markdown. [`seo-validation.php`](../../../examples/seo-validation.php) prints such a report for other data. This one starts with a summary:

```markdown
# SEO Validation Report

## Summary
- Status: warning
- Message: SEO validation completed with warnings.
- Score: 95
- Grade: A
- Valid: true
- Healthy: true
- Errors: 0
- Warnings: 1
- Info: 0
```

Below it, the report lists the issues, the points of each one, and the context:

```markdown
### Warnings
- description_too_short (field: description): Description is shorter than the recommended length.

## Deductions
- description_too_short (warning, field: description): -5 points
```

## Calculating a Validation Score

Once you have a `SeoValidationResultDTO` from `SeoMetaValidator::validate()`, you can calculate a score from 0 to 100 using the `SeoValidationScoreCalculator`. The score helper does not mutate the original validation result, and does not change the `SeoMetaValidator` behavior.

The default scoring works as follows:
- Starts at 100.
- `error` issues deduct 25 points each.
- `warning` issues deduct 5 points each.
- `info` issues deduct 0 points each.
- The score is clamped to always remain between 0 and 100.

The calculator assigns a letter grade based on the score:
- **A**: 90–100
- **B**: 80–89
- **C**: 70–79
- **D**: 60–69
- **F**: below 60

It also computes an `isHealthy` boolean (true by default when the score is 80 or more), and maps the deductions directly into an array of arrays (`code`, `severity`, `field`, `points`).

```php
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Service\SeoValidationScoreCalculator;

$metaData = [
    'title' => 'Missing Description',
];

// 1. Get the validation result
$result = SeoMetaValidator::validate($metaData);

// 2. Compute the score
$scoreDto = SeoValidationScoreCalculator::score($result);

// 3. Read the score attributes
echo "Score: {$scoreDto->score}\n";           // e.g. 95 (100 - 5 points for missing description warning)
echo "Grade: {$scoreDto->grade}\n";           // e.g. A
echo 'Healthy: ', $scoreDto->isHealthy ? 'true' : 'false', "\n"; // true

echo "Errors: {$scoreDto->errorCount}\n";
echo "Warnings: {$scoreDto->warningCount}\n";
echo "Info: {$scoreDto->infoCount}\n";

// Inspect point deductions
foreach ($scoreDto->deductions as $deduction) {
    echo "- Lost {$deduction['points']} points for {$deduction['code']} ({$deduction['severity']}) on field: {$deduction['field']}\n";
}
```

## Validation and Score Presets

Instead of manually building options arrays, you can use the `SeoValidationPreset` helper which provides ready-made options for both validation and scoring. Invalid preset names throw `SeoInvalidArgumentException`. The presets do not mutate external state or use static mutable cache.

* `minimal()`: Does not require canonical. Uses default scoring (errorPenalty 25, warningPenalty 5, infoPenalty 0, healthyMinimumScore 80).
* `standard()`: Requires canonical. Title limits 10-60. Description limits 50-160. Uses default scoring.
* `strict()`: Requires canonical. Title limits 20-60. Description limits 80-155. errorPenalty 30, warningPenalty 10, healthyMinimumScore 90.

```php
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Service\SeoValidationScoreCalculator;
use Maatify\Seo\Validation\Config\SeoValidationPreset;

$metaData = [
    'title' => 'Title Here',
    'description' => 'Description Here',
];

// Returns an independent plain array with 'validationOptions' and 'scoreOptions'
$preset = SeoValidationPreset::standard();
// Or dynamically: $preset = SeoValidationPreset::for('standard');

$result = SeoMetaValidator::validate(
    meta: $metaData,
    options: $preset['validationOptions']
);

$score = SeoValidationScoreCalculator::score(
    result: $result,
    options: $preset['scoreOptions']
);
```

## Validation and Score Options

You can also customize the validator rules by passing an `$options` array as the second argument. Invalid configurations (e.g. non-integers for lengths, or an option name that does not exist) will throw a `SeoInvalidArgumentException`.

```php
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Service\SeoValidationScoreCalculator;

$metaData = [
    'title' => 'Perfect Title Length Here',
    'description' => 'This description is long enough to pass the custom validation threshold we set.',
];

$options = [
    'requireCanonical' => true,      // Defaults to false
    'titleMinLength' => 15,          // Defaults to 10
    'titleMaxLength' => 60,          // Defaults to 60
    'descriptionMinLength' => 50,    // Defaults to 50
    'descriptionMaxLength' => 160,   // Defaults to 160
];

$result = SeoMetaValidator::validate($metaData, $options);

// Because 'canonical' is missing and requireCanonical is true,
// a 'missing_canonical' warning will be generated.

// Calculate score with customized penalties:
$scoreOptions = [
    'errorPenalty' => 50,         // Custom: Errors cost 50 points
    'warningPenalty' => 10,       // Custom: Warnings cost 10 points
    'infoPenalty' => 0,           // Custom: Info costs 0 points
    'healthyMinimumScore' => 90,  // Custom: Must score at least 90 to be isHealthy
];

$customScoreDto = SeoValidationScoreCalculator::score($result, $scoreOptions);
```

> **Note:** Providing invalid options (like an unknown option name, a string instead of an integer penalty, or a penalty below 0) to `SeoValidationScoreCalculator::score()` will throw a `SeoInvalidArgumentException`. The score helper is strictly framework-neutral and emits no headers, responses, routes, or controllers.

The [`product-seo-audit.php`](../../../examples/product-seo-audit.php) example
uses this metadata and Product JSON-LD input. The malformed `offers.price`
value is deliberate so the scoped validator can report the bad nested shape:

```php
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\JsonLd\DTO\ProductSchemaDTO;
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;
use Maatify\Seo\Validation\Mapper\SeoValidationReportExporter;

$metaTags = new MetaTagsDTO(
    title: 'Super Widget Pro - Product SEO Audit',
    description: 'A representative product page used to demonstrate the Product SEO audit pipeline.',
    canonicalUrl: 'https://example.com/products/super-widget-pro',
    robots: 'index,follow',
    openGraphTitle: 'Super Widget Pro',
    openGraphDescription: 'The Super Widget Pro is a representative product for this audit.',
    openGraphUrl: 'https://example.com/products/super-widget-pro',
    openGraphType: 'product',
    openGraphImage: 'https://cdn.example.com/images/super-widget-pro.jpg',
    twitterCard: 'summary_large_image',
    twitterTitle: 'Super Widget Pro',
    twitterDescription: 'Product SEO audit example for the Super Widget Pro.',
    twitterImage: 'https://cdn.example.com/images/super-widget-pro-twitter.jpg',
);
$productSchema = new ProductSchemaDTO(
    name: 'Super Widget Pro',
    description: 'The Super Widget Pro is a representative product for SEO auditing.',
    sku: 'WIDGET-PRO-100',
    brandName: 'WidgetCorp',
    additionalProperties: [
        'image' => 'https://cdn.example.com/images/super-widget-pro.jpg',
        'category' => 'Widgets',
        'offers' => [
            '@type' => 'Offer',
            'price' => ['unexpected' => 'shape'],
            'priceCurrency' => 'USD',
            'availability' => 'https://schema.org/InStock',
        ],
    ],
);
$auditInput = $metaTags->jsonSerialize();
$auditInput['jsonLd'] = [$productSchema->jsonSerialize()];
$report = SeoValidationReportBuilder::build(
    meta: $auditInput,
    context: [
        'page' => 'https://example.com/products/super-widget-pro',
        'audit' => 'Product SEO',
        'structuredData' => 'Product JSON-LD',
        'validationPipeline' => 'SeoValidationReportBuilder -> SeoMetaValidator',
    ],
);
$reportData = SeoValidationReportExporter::toArray($report);
$structuredDataFindings = array_filter(
    $reportData['issues'],
    static fn (array $issue): bool => is_string($issue['field']) && str_starts_with($issue['field'], 'jsonLd'),
);
$markdown = SeoValidationReportExporter::toMarkdown($report);
echo $markdown;
```

The report starts with this summary:

```markdown
# SEO Validation Report

## Summary
- Status: fail
- Message: SEO validation failed.
- Score: 75
- Grade: C
- Valid: false
- Healthy: false
- Errors: 1
- Warnings: 0
- Info: 0
```

Below it, the report lists the issues, the points of each one, and the context:

```markdown
### Errors
- json_ld_missing_type (field: jsonLd.0.offers.price.@type): JSON-LD nodes should include a non-empty @type.

## Deductions
- json_ld_missing_type (error, field: jsonLd.0.offers.price.@type): -25 points
```

`isValid` answers whether errors exist; warnings can coexist with a valid
result. The score is a separate configurable calculation. [Protocol and provider
checks](protocol-and-provider-checks.md) are separate again and do not mutate either value.

## Single validation report

`SeoValidationReportBuilder::build()` runs the existing metadata validator and score calculator and returns `SeoValidationReportDTO`. This exact input is used by the runnable [`seo-validation.php`](../../../examples/seo-validation.php) example:

```php
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;

$report = SeoValidationReportBuilder::build(
    meta: ['title' => '', 'description' => 'Short'],
    context: [
        'url' => 'https://example.com/products/42',
        'entityType' => 'product',
        'entityId' => 42,
        'source' => 'admin-audit',
    ],
);
```

The DTO's exact JSON serialization follows. The keys are snake_case because `SeoValidationReportDTO::jsonSerialize()` delegates to `toArray()`:

```json
{
  "is_valid": false,
  "is_healthy": false,
  "score": 70,
  "grade": "C",
  "error_count": 1,
  "warning_count": 1,
  "info_count": 0,
  "issues": [
    {"code": "missing_title", "severity": "error", "message": "Meta title is required.", "field": "title"},
    {"code": "description_too_short", "severity": "warning", "message": "Description is shorter than the recommended length.", "field": "description"}
  ],
  "errors": [
    {"code": "missing_title", "severity": "error", "message": "Meta title is required.", "field": "title"}
  ],
  "warnings": [
    {"code": "description_too_short", "severity": "warning", "message": "Description is shorter than the recommended length.", "field": "description"}
  ],
  "info": [],
  "deductions": [
    {"code": "missing_title", "severity": "error", "field": "title", "points": 25},
    {"code": "description_too_short", "severity": "warning", "field": "description", "points": 5}
  ],
  "context": {
    "url": "https://example.com/products/42",
    "entityType": "product",
    "entityId": 42,
    "source": "admin-audit"
  },
  "summary": {"status": "fail", "message": "SEO validation failed."}
}
```

Here `isValid` is false because one error exists; `isHealthy` is false because the score is below the default healthy threshold. The warning remains a returned diagnostic and contributes a five-point deduction; it does not throw. `context` is carried through as provided. `toArray()` returns this same snake_case shape, and `SeoValidationReportExporter::toJson($report)` JSON-encodes the same DTO data using pretty, unescaped slash/Unicode defaults. It is the JSON representation above, not a separate report schema.

`SeoValidationReportExporter::toSummaryArray($report)` uses camelCase keys and leaves out the issues:

```json
{
  "isValid": false,
  "isHealthy": false,
  "score": 70,
  "grade": "C",
  "errorCount": 1,
  "warningCount": 1,
  "infoCount": 0,
  "status": "fail",
  "message": "SEO validation failed."
}
```

`toMarkdown()` returns the following executed text for that same report:

```markdown
# SEO Validation Report

## Summary
- Status: fail
- Message: SEO validation failed.
- Score: 70
- Grade: C
- Valid: false
- Healthy: false
- Errors: 1
- Warnings: 1
- Info: 0

## Issues

### Errors
- missing_title (field: title): Meta title is required.

### Warnings
- description_too_short (field: description): Description is shorter than the recommended length.

### Info
- None

## Deductions
- missing_title (error, field: title): -25 points
- description_too_short (warning, field: description): -5 points

## Context
- url: https://example.com/products/42
- entityType: product
- entityId: 42
- source: admin-audit
```

Invalid `validationOptions` or `scoreOptions` throw `SeoInvalidArgumentException`; ordinary missing/short content returns issue records. The builder does not mutate input metadata or emit HTTP output. JSON encoding failure from the exporter also throws `SeoInvalidArgumentException`.

## Batch report

`SeoValidationBatchReportBuilder::build()` requires a non-empty list of associative items; each item must contain `meta` as an array or object and can carry its own `context`. The builder merges `sharedContext` first and item context second, so item values override shared values:

```php
use Maatify\Seo\Validation\Builder\SeoValidationBatchReportBuilder;

$batch = SeoValidationBatchReportBuilder::build(
    items: [
        [
            'meta' => [
                'title' => 'A useful product page title',
                'description' => 'This useful product page description is long enough for ordinary search result snippets.',
                'canonical' => 'https://example.com/products/useful',
                'robots' => 'index,follow',
            ],
            'context' => ['url' => 'https://example.com/products/useful', 'entityType' => 'product', 'entityId' => 42],
        ],
        [
            'meta' => ['title' => 'A useful product page title'],
            'context' => ['url' => 'https://example.com/products/missing-description', 'entityType' => 'product', 'entityId' => 43],
        ],
    ],
    sharedContext: ['language' => 'en', 'source' => 'admin-audit'],
);
```

This two-item case has one passing item and one item with a missing-description warning. The complete `SeoValidationBatchReportDTO` serialization, including both full per-report shapes, is:

```json
{
  "is_valid": true,
  "is_healthy": false,
  "total_count": 2,
  "valid_count": 2,
  "invalid_count": 0,
  "healthy_count": 2,
  "unhealthy_count": 0,
  "error_count": 0,
  "warning_count": 1,
  "info_count": 0,
  "average_score": 97.5,
  "min_score": 95,
  "max_score": 100,
  "reports": [
    {
      "is_valid": true,
      "is_healthy": true,
      "score": 100,
      "grade": "A",
      "error_count": 0,
      "warning_count": 0,
      "info_count": 0,
      "issues": [],
      "errors": [],
      "warnings": [],
      "info": [],
      "deductions": [],
      "context": {"language": "en", "source": "admin-audit", "url": "https://example.com/products/useful", "entityType": "product", "entityId": 42},
      "summary": {"status": "pass", "message": "SEO validation passed."}
    },
    {
      "is_valid": true,
      "is_healthy": true,
      "score": 95,
      "grade": "A",
      "error_count": 0,
      "warning_count": 1,
      "info_count": 0,
      "issues": [
        {"code": "missing_description", "severity": "warning", "message": "Meta description is recommended.", "field": "description"}
      ],
      "errors": [],
      "warnings": [
        {"code": "missing_description", "severity": "warning", "message": "Meta description is recommended.", "field": "description"}
      ],
      "info": [],
      "deductions": [
        {"code": "missing_description", "severity": "warning", "field": "description", "points": 5}
      ],
      "context": {"language": "en", "source": "admin-audit", "url": "https://example.com/products/missing-description", "entityType": "product", "entityId": 43},
      "summary": {"status": "warning", "message": "SEO validation completed with warnings."}
    }
  ],
  "summary": {"status": "warning", "message": "SEO batch validation completed with warnings."}
}
```

The aggregate counts are `totalCount=2`, `validCount=2`, `invalidCount=0`, `healthyCount=2`, `unhealthyCount=0`, `errorCount=0`, `warningCount=1`, and `infoCount=0`; score statistics are average `97.5`, min `95`, max `100`. At batch level `isHealthy` is false when warnings exist, even though both per-item reports are individually healthy. The summary status is `warning` because the batch contains a warning.

`SeoValidationBatchReportExporter::toSummaryArray($batch)` gives a short form:

```json
{
  "isValid": true,
  "isHealthy": false,
  "totalCount": 2,
  "validCount": 2,
  "invalidCount": 0,
  "healthyCount": 2,
  "unhealthyCount": 0,
  "errorCount": 0,
  "warningCount": 1,
  "infoCount": 0,
  "averageScore": 97.5,
  "minScore": 95,
  "maxScore": 100,
  "status": "warning",
  "message": "SEO batch validation completed with warnings."
}
```

`SeoValidationBatchReportExporter::toJson($batch)` JSON-encodes the same complete nested DTO serialization shown above; it is not the compact summary. `toMarkdown()` returns a plain-text summary with per-report results and context:

```markdown
# SEO Validation Batch Report

## Summary
- Status: warning
- Message: SEO batch validation completed with warnings.
- Valid: true
- Healthy: false
- Total: 2
- Valid Count: 2
- Invalid Count: 0
- Healthy Count: 2
- Unhealthy Count: 0
- Errors: 0
- Warnings: 1
- Info: 0
- Average Score: 97.5
- Min Score: 95
- Max Score: 100

## Reports

### Report 1
- Status: pass
- Message: SEO validation passed.
- Score: 100
- Grade: A
- Valid: true
- Healthy: true
- Errors: 0
- Warnings: 0
- Info: 0
- Context:
  - language: en
  - source: admin-audit
  - url: https://example.com/products/useful
  - entityType: product
  - entityId: 42

### Report 2
- Status: warning
- Message: SEO validation completed with warnings.
- Score: 95
- Grade: A
- Valid: true
- Healthy: true
- Errors: 0
- Warnings: 1
- Info: 0
- Context:
  - language: en
  - source: admin-audit
  - url: https://example.com/products/missing-description
  - entityType: product
  - entityId: 43
```

For a dashboard or CI gate, use the summary counts/status to choose the Host action and inspect `reports` for item-level details. `fail` means at least one report is invalid; `warning` means all are valid but the batch is unhealthy or has warnings; `pass` means all are valid and healthy and there are no warnings. Empty/non-list batches, missing `meta`, invalid `meta` types, or non-array context throw `SeoInvalidArgumentException`; content warnings/errors remain diagnostics inside each report. The batch builder and exporters do not send HTTP output or mutate the input.

[`examples/seo-validation.php`](../../../examples/seo-validation.php) prints all the report and batch outputs above.
