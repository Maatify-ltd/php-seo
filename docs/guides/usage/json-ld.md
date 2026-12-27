# JSON-LD

[Back to the usage guide](../USAGE_GUIDE.md)

The library can generate structured data script tags from JSON-LD builders, raw associative arrays, or `JsonLdSchemaDTO`.

## Using JSON-LD Builders (Recommended)

The library provides fluent builders for common schema types (e.g., `Article`, `Product`, `Organization`, `WebSite`).

`ArticleJsonLdBuilder` and `OrganizationJsonLdBuilder` cover several types, such as `NewsArticle` and `OnlineStore`. The constructor and `setType()` throw `SeoInvalidArgumentException` for any other type. To write another subtype, such as `NGO`, use `set('@type', 'NGO')`.

The executed [`jsonld-builders.php`](../../../examples/jsonld-builders.php)
fixture uses these Product-builder inputs and emits the following script:

```php
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$productBuilder = new ProductJsonLdBuilder();
$productBuilder
    ->setName('Maatify Demo Product')
    ->setDescription('A demo product showcasing the JSON-LD Builder.')
    ->setSku('DEMO-PROD-01')
    ->setBrand('Maatify')
    ->setImage('https://example.com/images/product.jpg')
    ->setCategory('Software')
    ->setUrl('https://example.com/products/demo-product')
    ->setCurrency('USD')
    ->setPrice('29.99')
    ->setAvailability(ItemAvailabilityEnum::InStock)
    ->setCondition(OfferItemConditionEnum::NewCondition)
    ->setAggregateRating(4.9, 150);

$renderer = new JsonLdScriptRenderer();
echo $renderer->render($productBuilder);
```

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Product","name":"Maatify Demo Product","description":"A demo product showcasing the JSON-LD Builder.","sku":"DEMO-PROD-01","brand":{"@type":"Brand","name":"Maatify"},"image":"https://example.com/images/product.jpg","category":"Software","url":"https://example.com/products/demo-product","offers":{"@type":"Offer","priceCurrency":"USD","price":"29.99","availability":"https://schema.org/InStock","itemCondition":"https://schema.org/NewCondition"},"aggregateRating":{"@type":"AggregateRating","ratingValue":4.9,"reviewCount":150}}</script>
```

The setters for the availability and condition of an offer, and for the status
and attendance mode of an event, accept an enum case from
`Maatify\Seo\JsonLd\Enum`, the Schema.org name such as `InStock`, or its URL,
and always write the URL. Any other value throws `SeoInvalidArgumentException`,
so a typo does not reach the page. To write a value outside Schema.org, use
`set()`, or pass an offer as an array.

## Shipping and loyalty policies of a store

`OrganizationJsonLdBuilder` holds the policies that apply to the whole store: `setHasMerchantReturnPolicy()`, `setHasShippingService()`, and `setHasMemberProgram()`. Each accepts one policy or a list, and adds the type of the policy when it is missing. Write the `@type` of every object inside the policy:

```php
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;

$store = OrganizationJsonLdBuilder::onlineStore()
    ->setName('Example Store')
    ->setHasShippingService([
        'name' => 'Standard shipping',
        'shippingConditions' => [
            '@type' => 'ShippingConditions',
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'EG'],
            'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => '50', 'currency' => 'EGP'],
        ],
    ])
    ->setHasMemberProgram([
        'name' => 'Example Plus',
        'description' => 'Points on every order.',
        'hasTiers' => [
            '@type' => 'MemberProgramTier',
            '@id' => '#plus',
            'name' => 'Plus',
            'hasTierBenefit' => 'https://schema.org/TierBenefitLoyaltyPoints',
            'membershipPointsEarned' => 5,
        ],
    ]);
```

Google lists the properties it reads in its [shipping policy](https://developers.google.com/search/docs/appearance/structured-data/shipping-policy) and [loyalty program](https://developers.google.com/search/docs/appearance/structured-data/loyalty-program) pages. The package does not check them.

## Questions and answers from users

Use `QAPageJsonLdBuilder` for a page about one question that users can answer. It adds the missing types of the question, its answers, comments, and authors:

```php
use Maatify\Seo\JsonLd\Builder\QAPageJsonLdBuilder;

$page = (new QAPageJsonLdBuilder())->setMainEntity([
    'name' => 'How many ounces are there in a pound?',
    'answerCount' => 2,
    'acceptedAnswer' => [
        'text' => '1 pound is equal to 16 ounces.',
        'url' => 'https://example.com/question1#answer1',
        'upvoteCount' => 12,
        'author' => ['name' => 'Julius Fernandez', 'url' => 'https://example.com/profiles/julius'],
    ],
    'suggestedAnswer' => [
        ['text' => 'I think it is 18.', 'url' => 'https://example.com/question1#answer2'],
    ],
]);
```

Google shows the rich result only when the question has an answer ([Q&A page](https://developers.google.com/search/docs/appearance/structured-data/qapage)). For the site's own FAQ, where users cannot add answers, use `FAQPageJsonLdBuilder`.

## Forum discussions

Use `DiscussionForumPostingJsonLdBuilder` for the first post of a discussion. The replies go in `comment`, and a reply can hold its own replies:

```php
use Maatify\Seo\JsonLd\Builder\DiscussionForumPostingJsonLdBuilder;

$post = (new DiscussionForumPostingJsonLdBuilder())
    ->setHeadline('Which framework do you use?')
    ->setText('I am starting a new project.')
    ->setUrl('https://example.com/forum/42')
    ->setAuthor(['name' => 'Mary Stone', 'url' => 'https://example.com/profiles/mary'])
    ->setDatePublished('2026-03-01T08:34:34+02:00')
    ->addComment([
        'text' => 'None, plain PHP.',
        'author' => 'Joe Cobb',
        'datePublished' => '2026-03-01T09:46:02+02:00',
        'comment' => [
            ['text' => 'Same here.', 'author' => 'Kara Weber', 'datePublished' => '2026-03-01T09:50:25+02:00'],
        ],
    ]);
```

Google requires `author`, `datePublished`, and one of `text`, `image`, or `video` for the post and for each comment. A post that lives on another page, and has its `url`, can omit the content ([discussion forum](https://developers.google.com/search/docs/appearance/structured-data/discussion-forum)). The package does not check this.

## Paid articles

When an article needs a subscription or a registration, tell Google which parts are paid, so that it does not take the difference for cloaking ([paywalled content](https://developers.google.com/search/docs/appearance/structured-data/paywalled-content)). Each `cssSelector` is a class selector for a section in the HTML of the page, such as `.section1`. Do not put one paid section inside another:

```php
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;

$article = ArticleJsonLdBuilder::newsArticle()
    ->setHeadline('A report for subscribers')
    ->setIsAccessibleForFree(false)
    ->setHasPart([
        ['isAccessibleForFree' => false, 'cssSelector' => '.section1'],
        ['isAccessibleForFree' => false, 'cssSelector' => '.section2'],
    ]);
```

## Using a raw associative array

```php
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$renderer = new JsonLdScriptRenderer();

$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => 'Understanding JSON-LD',
];

echo $renderer->render($schema);
```

## Using `JsonLdSchemaDTO`

```php
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$renderer = new JsonLdScriptRenderer();

$schemaDto = new JsonLdSchemaDTO([
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    'name' => 'Homepage',
]);

echo $renderer->render($schemaDto);
```

The renderer returns a `<script type="application/ld+json">` string. Builders
produce schema-shaped data and can be passed to the renderer as they are; `toArray()` exposes that data,
`JsonLdSchemaDTO` is the package's serializable wrapper, and
`JsonLdScriptRenderer` encodes and HTML-safe renders it. Generation and the
package's scoped structural/property-range checks do not establish Google Rich
Results eligibility or Merchant Center status.

## Optional Spatie schema adapter

If your project utilizes the popular `spatie/schema-org` package, the SEO library provides an optional adapter (`SpatieSchemaAdapter`) to convert Spatie schema objects into native `JsonLdSchemaDTO` objects.

**Note:** The `spatie/schema-org` dependency is strictly optional and not required by the Maatify SEO library. It is provided via `composer suggest`.

```php
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\JsonLd\Adapter\Spatie\SpatieSchemaAdapter;

// Same local toArray() fixture values as schema-output.php.
$localSchemaObject = new class {
    public function toArray(): array {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => 'John Doe'
        ];
    }
};

$adapter = new SpatieSchemaAdapter();
$adaptedSchema = $adapter->toJsonLdSchemaDTO($localSchemaObject);
$html = (new JsonLdScriptRenderer())->render($adaptedSchema);

echo $html;
```

The adapter converts a supported Spatie object to the package's native
`JsonLdSchemaDTO`; the normal package renderer then returns the same kind of
JSON-LD script string as for package builders. The runnable
[`schema-output.php`](../../../examples/schema-output.php) uses a local fake object
with `toArray()` so it remains runnable without installing Spatie; an
application that passes an actual Spatie object must install the optional
dependency itself. The code above uses the same local `toArray()` values as
[`schema-output.php`](../../../examples/schema-output.php) and renders this script:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"Person","name":"John Doe"}</script>
```
