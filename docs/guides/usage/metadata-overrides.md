# Metadata with SEO Overrides

[Back to the usage guide](../USAGE_GUIDE.md)

To create the tables and the services of this page, see [Set up the database services](service-setup.md).

`MetaGeneratorService` turns Host-supplied page defaults and the active SEO override for an entity/language into a `MetaTagsDTO`. Missing active overrides leave the defaults in place. When configured with a Host implementation of `HostUrlGeneratorInterface`, it can use the Host-generated entity URL if the command has no non-blank explicit canonical. The Host owns route and URL policy; the service contract documents exact precedence, fallback, exception, and output semantics.

This input is the override-present case in
[`seo-override-meta-generation.php`](../../../examples/seo-override-meta-generation.php).
The example configures in-memory override services and a Host URL
generator before executing it; here those configured services are represented
by `$overrideCommandService` and `$metaGeneratorService`.

```php
use Maatify\Seo\Metadata\Command\GenerateMetaTagsCommand;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;

$hostProduct = [
    'id' => '42',
    'name' => 'Super Widget Pro',
    'description' => 'Default product description loaded from the Host product record.',
    'slug' => 'super-widget-pro',
];

$overrideCommandService->create(new CreateSeoOverrideCommand(
    entityType: 'product',
    entityId: '42',
    languageId: 1,
    metaTitle: 'Manual Product Title | Example Store',
    metaDescription: 'Manual product description supplied by the SEO override workflow.',
));

$metaTags = $metaGeneratorService->generate(new GenerateMetaTagsCommand(
    entityType: 'product',
    entityId: $hostProduct['id'],
    languageId: 1,
    defaultTitle: $hostProduct['name'],
    defaultDescription: $hostProduct['description'],
    slug: $hostProduct['slug'],
    canonicalUrl: 'https://example.com/products/super-widget-pro',
));
$selectedMeta = array_intersect_key(
    $metaTags->jsonSerialize(),
    array_flip(['title', 'description', 'canonical_url', 'robots', 'open_graph_title', 'twitter_title']),
);
echo json_encode($selectedMeta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

// $metaTags is a MetaTagsDTO ready for a package renderer or Host template.
```

These are selected fields from the serialized `MetaTagsDTO` returned for that
input; the example prints the complete DTO:

```json
{
  "title": "Manual Product Title | Example Store",
  "description": "Manual product description supplied by the SEO override workflow.",
  "canonical_url": "https://example.com/products/super-widget-pro",
  "robots": "index,follow",
  "open_graph_title": "Manual Product Title | Example Store",
  "twitter_title": "Manual Product Title | Example Store"
}
```

For a sharing image, `og:type`, `twitter:card`, and the site name, pass `social` too. The same argument exists in
`RenderSeoPageCommand`. Without it, the page has no sharing image, `og:type`, or `twitter:card`:

```php
use Maatify\Seo\Metadata\Command\GenerateMetaTagsCommand;
use Maatify\Seo\Metadata\DTO\SocialDefaultsDTO;

$command = new GenerateMetaTagsCommand(
    entityType: 'product',
    entityId: '42',
    languageId: 1,
    defaultTitle: 'Super Widget Pro',
    defaultDescription: 'A widget for every job.',
    social: new SocialDefaultsDTO(
        imageUrl: 'https://example.com/widget.jpg',
        imageAlt: 'The widget on a desk',
        siteName: 'Example Store',
    ),
);
```

An empty string leaves out its tag, such as `twitterCard: ''`. For a page without an image, leave `imageUrl` out.

The Host first loads the product through its own repository/service; the
`$hostProduct` array stands in for that already-loaded record. The package
does not perform this entity lookup. It receives the Host's defaults and slug,
queries the active override, and uses the explicit canonical supplied in the
command. See the maintained [MetaGeneratorService contract](../../SEO/library/META_GENERATOR_SERVICE_CONTRACT.md)
for complete precedence, fallback, exception, and output semantics and the
[SEO_PACKAGE_REFERENCE.md](../../../SEO_PACKAGE_REFERENCE.md) for the package-level
contract.

With no active override, the example keeps `Default Article Title` and
`Default article description used by the fallback path.` and obtains
`https://example.com/en/article/seo-library-integration` from the Host URL
generator. The executed fallback call uses these exact values:

```php
$fallbackMeta = $metaGeneratorService->generate(new GenerateMetaTagsCommand(
    entityType: 'article',
    entityId: '99',
    languageId: 1,
    defaultTitle: 'Default Article Title',
    defaultDescription: 'Default article description used by the fallback path.',
    slug: 'seo-library-integration',
));
$selectedFallback = array_intersect_key(
    $fallbackMeta->jsonSerialize(),
    array_flip(['title', 'description', 'canonical_url', 'robots']),
);
echo json_encode($selectedFallback, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
```

Its selected serialized result is:

```json
{
  "title": "Default Article Title",
  "description": "Default article description used by the fallback path.",
  "canonical_url": "https://example.com/en/article/seo-library-integration",
  "robots": "index,follow"
}
```

Only `SeoNotFoundException` from the override lookup is treated as absence;
other failures propagate. See the narrower maintained contract for exact trim,
blank, fallback, and exception rules.
