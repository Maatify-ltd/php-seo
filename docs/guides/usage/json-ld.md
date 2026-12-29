# JSON-LD

[Back to the usage guide](../USAGE_GUIDE.md)

The library can generate structured data script tags from JSON-LD builders, raw associative arrays, or `JsonLdSchemaDTO`.

## Choose a builder

All builders are in `Maatify\Seo\JsonLd\Builder`. Pass the builder to `schema()` of `FluentSeoBuilder`, or render it with `JsonLdScriptRenderer`.

| The page shows | Builder |
| --- | --- |
| one product | `ProductJsonLdBuilder`, with `OfferJsonLdBuilder` for its price |
| a product with sizes or colors | `ProductGroupJsonLdBuilder` ([product data](product-data.md)) |
| a list of products or posts | `ItemListJsonLdBuilder`, or `CollectionPageJsonLdBuilder` for the page itself |
| an article, a blog post, or news | `ArticleJsonLdBuilder` |
| the path to the page | `BreadcrumbJsonLdBuilder` |
| the home page of a site | `WebSiteJsonLdBuilder` and `OrganizationJsonLdBuilder` |
| the return policy of a store | `MerchantReturnPolicyJsonLdBuilder` inside `OrganizationJsonLdBuilder` ([below](#return-policy-of-a-store)) |
| the shipping options of a store | `ShippingServiceJsonLdBuilder` inside `OrganizationJsonLdBuilder` ([below](#shipping-of-a-store)) |
| the loyalty program of a store | `MemberProgramJsonLdBuilder` inside `OrganizationJsonLdBuilder` ([below](#loyalty-program-of-a-store)) |
| a shop, a restaurant, or another place to visit | `LocalBusinessJsonLdBuilder` |
| a holiday home that guests book | `VacationRentalJsonLdBuilder` ([below](#vacation-rentals)) |
| a service | `ServiceJsonLdBuilder` |
| an event | `EventJsonLdBuilder` |
| a job | `JobPostingJsonLdBuilder` |
| the rating of a company as a place to work | `EmployerAggregateRatingJsonLdBuilder` ([below](#ratings-of-employers)) |
| a recipe | `RecipeJsonLdBuilder` |
| a video | `VideoObjectJsonLdBuilder` |
| a course, a book, a movie, an album, a dataset, or an app | `CourseJsonLdBuilder`, `BookJsonLdBuilder`, `MovieJsonLdBuilder`, `MusicAlbumJsonLdBuilder`, `DatasetJsonLdBuilder`, `SoftwareApplicationJsonLdBuilder` |
| a person or an author | `ProfilePageJsonLdBuilder` and `PersonJsonLdBuilder` |
| one question that users answer | `QAPageJsonLdBuilder` |
| flashcards for learning | `QuizJsonLdBuilder` ([below](#flashcards)) |
| a tool that solves math problems | `MathSolverJsonLdBuilder` ([below](#math-solvers)) |
| a forum discussion | `DiscussionForumPostingJsonLdBuilder` |
| the questions and answers of the site itself | `FAQPageJsonLdBuilder` |
| about or contact details | `AboutPageJsonLdBuilder`, `ContactPageJsonLdBuilder` |
| search results of the site | `SearchResultsPageJsonLdBuilder` |
| how to do something, in steps | `HowToJsonLdBuilder` |
| a part of another schema: a price range, a rating, a review, an image, or a sound | `AggregateOfferJsonLdBuilder`, `AggregateRatingJsonLdBuilder`, `ReviewJsonLdBuilder`, `ImageObjectJsonLdBuilder`, `AudioObjectJsonLdBuilder` |
| anything else | `WebPageJsonLdBuilder`, or an array with your own `@type` |

Not every type gives a rich result. Google lists the ones it uses in its [search gallery](https://developers.google.com/search/docs/appearance/structured-data/search-gallery).
It no longer shows the rich results of FAQ pages (since [May 2026](https://developers.google.com/search/updates#deprecating-the-faq-rich-result-feature)) and
[how-to pages](https://developers.google.com/search/blog/2023/08/howto-faq-changes), or the
[sitelinks search box](https://developers.google.com/search/blog/2024/10/sitelinks-search-box). `FAQPageJsonLdBuilder`, `HowToJsonLdBuilder`, and
`setSearchAction()` still write valid Schema.org data for other readers.

[`jsonld-page-types.php`](../../../examples/jsonld-page-types.php) writes the JSON-LD of a home page, a shop, an event, a job, a recipe, a video, an author, and an FAQ.

## Article, breadcrumbs, event, and FAQ

```php
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\EventJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\FAQPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\EventAttendanceModeEnum;
use Maatify\Seo\JsonLd\Enum\EventStatusTypeEnum;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;

$article = ArticleJsonLdBuilder::blogPosting()
    ->setHeadline('How to choose running shoes')
    ->setImage('https://example.com/images/guide.jpg')
    ->setAuthor(['@type' => 'Person', 'name' => 'Mary Stone', 'url' => 'https://example.com/authors/mary'])
    ->setDatePublished('2026-03-01T08:00:00+02:00')
    ->setDateModified('2026-03-05T10:30:00+02:00');

$breadcrumbs = (new BreadcrumbJsonLdBuilder())
    ->addItem('Home', 'https://example.com/')
    ->addItem('Guides', 'https://example.com/guides')
    ->addItem('Running shoes');

$event = (new EventJsonLdBuilder())
    ->setName('City Marathon')
    ->setStartDate('2026-10-04T07:00:00+02:00')
    ->setEndDate('2026-10-04T13:00:00+02:00')
    ->setEventStatus(EventStatusTypeEnum::EventScheduled)
    ->setEventAttendanceMode(EventAttendanceModeEnum::OfflineEventAttendanceMode)
    ->setLocation([
        '@type' => 'Place',
        'name' => 'City Park',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Cairo', 'addressCountry' => 'EG'],
    ]);

$faq = (new FAQPageJsonLdBuilder())
    ->addQuestion('How long does delivery take?', 'Two to four working days.')
    ->addQuestion('Can I return a pair?', 'Yes, for 30 days.');

$renderer = new JsonLdScriptRenderer();
foreach ([$article, $breadcrumbs, $event, $faq] as $schema) {
    echo $renderer->render($schema), "\n";
}
```

Each line of the output is one `<script type="application/ld+json">` tag. The breadcrumbs, for example:

```html
<script type="application/ld+json">{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","position":1,"name":"Home","item":"https://example.com/"},{"@type":"ListItem","position":2,"name":"Guides","item":"https://example.com/guides"},{"@type":"ListItem","position":3,"name":"Running shoes"}]}</script>
```

The last breadcrumb is the page itself, so it may omit its URL.

## Using JSON-LD Builders (Recommended)

The library provides fluent builders for common schema types (e.g., `Article`, `Product`, `Organization`, `WebSite`).

`ArticleJsonLdBuilder` and `OrganizationJsonLdBuilder` cover several types, such as `NewsArticle` and `OnlineStore`. The constructor and `setType()` throw `SeoInvalidArgumentException` for any other type. To write another subtype, such as `NGO`, use `set('@type', 'NGO')`.

To choose the type after the builder is made, call `asArticle()`, `asBlogPosting()`, or `asNewsArticle()` of an article, and
`asOrganization()`, `asLocalBusiness()`, `asCorporation()`, `asStore()`, or `asOnlineStore()` of an organization.

[Builder methods](builder-methods.md) lists every method of every builder.

A setter for another entity or an image accepts a builder, an array, or a list of them, and most accept text too. An array without an `@type` gets the usual one, such as `ImageObject` for an image. An array with a string key is one node, so use `array_values()` for a list with your own keys:

```php
$recipe
    ->setImage(['url' => 'https://example.com/pie.jpg', 'width' => 1200])
    ->setRecipeInstructions(['Mix the flour.', ['text' => 'Bake for 30 minutes.', 'url' => 'https://example.com/pie#bake']])
    ->setReview(['author' => ['@type' => 'Person', 'name' => 'Mona'], 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => 5]]);
```

The builders write `@context`. `FluentSeoBuilder` and the `extraSchemas` option also add the one of Schema.org to an array without it;
`JsonLdScriptRenderer` alone writes an array as you give it. A builder inside another builder loses its `@context`. To use a prefix of your own, set its context on the outer builder.

The executed [`jsonld-builders.php`](../../../examples/jsonld-builders.php)
example uses these Product-builder inputs and emits the following script:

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

The setters for the availability and condition of an offer, for the status and
attendance mode of an event, and for the fixed values of a return policy,
a shipping service, and a loyalty program tier accept an enum case from
`Maatify\Seo\JsonLd\Enum`, the Schema.org name such as `InStock`, or its URL,
and always write the URL. Any other value throws `SeoInvalidArgumentException`,
so a typo does not reach the page. To write a value outside Schema.org, use
`set()`, or pass the offer, seasonal return policy, or loyalty tier as an array.

## Return policy of a store

Build the policy with `MerchantReturnPolicyJsonLdBuilder`, and put it on the one page that describes the policies of the store:

```php
use Maatify\Seo\JsonLd\Builder\MerchantReturnPolicyJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\MerchantReturnEnum;
use Maatify\Seo\JsonLd\Enum\RefundTypeEnum;
use Maatify\Seo\JsonLd\Enum\ReturnFeesEnum;
use Maatify\Seo\JsonLd\Enum\ReturnMethodEnum;

$policy = (new MerchantReturnPolicyJsonLdBuilder())
    ->setApplicableCountry(['EG', 'SA'])
    ->setReturnPolicyCategory(MerchantReturnEnum::MerchantReturnFiniteReturnWindow)
    ->setMerchantReturnDays(30)
    ->setReturnMethod([ReturnMethodEnum::ReturnByMail, ReturnMethodEnum::ReturnInStore])
    ->setReturnFees(ReturnFeesEnum::ReturnShippingFees)
    ->setReturnShippingFeesAmount(['value' => 50, 'currency' => 'EGP'])
    ->setRefundType(RefundTypeEnum::FullRefund)
    ->addSeasonalOverride(MerchantReturnEnum::MerchantReturnFiniteReturnWindow, '2026-11-20', '2026-11-30', 14);

$store = OrganizationJsonLdBuilder::onlineStore()
    ->setName('Example Store')
    ->setHasMerchantReturnPolicy($policy);
```

A product with its own policy takes the same builder in `OfferJsonLdBuilder::setHasMerchantReturnPolicy()`. Google reads fewer properties there.

Google requires the countries and the category, and also the number of days for a policy with a limited time. A policy with only `setMerchantReturnLink()` is enough too. Its [return policy](https://developers.google.com/search/docs/appearance/structured-data/return-policy) page lists the properties and the enum values it reads. The package does not check them.

## Shipping of a store

Build each shipping option with `ShippingServiceJsonLdBuilder`. It adds the missing types inside the conditions:

```php
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ShippingServiceJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\FulfillmentTypeEnum;

$standard = (new ShippingServiceJsonLdBuilder())
    ->setName('Standard shipping')
    ->setFulfillmentType(FulfillmentTypeEnum::FulfillmentTypeDelivery)
    ->setHandlingTime(['duration' => ['minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY']])
    ->addShippingConditions([
        'shippingDestination' => ['addressCountry' => 'EG'],
        'orderValue' => ['maxValue' => 999.99, 'currency' => 'EGP'],
        'shippingRate' => ['value' => 50, 'currency' => 'EGP'],
        'transitTime' => ['duration' => ['minValue' => 1, 'maxValue' => 3, 'unitCode' => 'DAY']],
    ])
    ->addShippingConditions([
        'shippingDestination' => ['addressCountry' => 'EG'],
        'orderValue' => ['minValue' => 1000, 'currency' => 'EGP'],
        'shippingRate' => ['value' => 0, 'currency' => 'EGP'],
    ]);

$store = OrganizationJsonLdBuilder::onlineStore()
    ->setName('Example Store')
    ->setHasShippingService($standard);
```

For more than one option, pass a list of builders to `setHasShippingService()`. Google requires `shippingConditions`. Its [shipping policy](https://developers.google.com/search/docs/appearance/structured-data/shipping-policy) page lists the properties it reads. The package does not check them. The shipping of one offer is a different type, `OfferShippingDetails`, in `OfferJsonLdBuilder::setShippingDetails()`.

## Loyalty program of a store

Build the program with `MemberProgramJsonLdBuilder`, and add each tier with its benefits:

```php
use Maatify\Seo\JsonLd\Builder\MemberProgramJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\TierBenefitEnum;

$program = (new MemberProgramJsonLdBuilder())
    ->setName('Example Plus')
    ->setDescription('Points on every order.')
    ->setUrl('https://example.com/plus')
    ->addTier('Silver', TierBenefitEnum::TierBenefitLoyaltyPoints, membershipPointsEarned: 5, id: 'https://example.com/plus#silver')
    ->addTier(
        'Gold',
        [TierBenefitEnum::TierBenefitLoyaltyPoints, TierBenefitEnum::TierBenefitLoyaltyPrice],
        membershipPointsEarned: 10,
        hasTierRequirement: ['@type' => 'MonetaryAmount', 'value' => 5000, 'currency' => 'EGP'],
        id: 'https://example.com/plus#gold',
    );

$store = OrganizationJsonLdBuilder::onlineStore()
    ->setName('Example Store')
    ->setHasMemberProgram($program);
```

A shipping option for one tier refers to it by its `@id`: `$shipping->setValidForMemberTier(['@id' => 'https://example.com/plus#gold'])`. A store with such an option also needs one for everyone else. Google requires the name and description of the program, and the name and benefits of each tier. It reads only the points and price benefits. Its [loyalty program](https://developers.google.com/search/docs/appearance/structured-data/loyalty-program) page lists the properties. The package does not check them.

## Vacation rentals

Use `VacationRentalJsonLdBuilder` for the page of one home. The home itself, with its beds and amenities, goes in `containsPlace`. The builder adds the missing types inside it:

```php
use Maatify\Seo\JsonLd\Builder\VacationRentalJsonLdBuilder;

$rental = (new VacationRentalJsonLdBuilder())
    ->setName('House by the sea')
    ->setDescription('A quiet house with two bedrooms, a few steps from the beach.')
    ->setIdentifier('rental-42')
    ->setAdditionalType('House')
    ->setImage([
        'https://example.com/rentals/42/front.jpg',
        'https://example.com/rentals/42/living-room.jpg',
        'https://example.com/rentals/42/kitchen.jpg',
        'https://example.com/rentals/42/bedroom-1.jpg',
        'https://example.com/rentals/42/bedroom-2.jpg',
        'https://example.com/rentals/42/bathroom.jpg',
        'https://example.com/rentals/42/balcony.jpg',
        'https://example.com/rentals/42/beach.jpg',
    ])
    ->setAddress([
        'streetAddress' => '12 Sea Road',
        'addressLocality' => 'Alexandria',
        'addressRegion' => 'Alexandria Governorate',
        'postalCode' => '21500',
        'addressCountry' => 'EG',
    ])
    ->setGeo('31.20010', '29.91870')
    ->setCheckinTime('15:00:00+02:00')
    ->setCheckoutTime('11:00:00+02:00')
    ->setContainsPlace([
        'additionalType' => 'EntirePlace',
        'occupancy' => ['value' => 4],
        'numberOfBedrooms' => 2,
        'numberOfBathroomsTotal' => 1,
        'bed' => [['numberOfBeds' => 2, 'typeOfBed' => 'Double']],
        'amenityFeature' => [['name' => 'wifi', 'value' => true], ['name' => 'beachAccess', 'value' => true]],
    ])
    ->setAggregateRating(['ratingValue' => 4.8, 'reviewCount' => 25])
    ->addReview([
        'author' => ['name' => 'Mary Stone'],
        'reviewRating' => ['ratingValue' => 5],
        'datePublished' => '2026-08-01',
    ]);
```

Google shows this only for sites that have access to its Hotel Center. It requires the name, the identifier, the location with at least five decimal places, at least eight images, and the number of guests ([vacation rental](https://developers.google.com/search/docs/appearance/structured-data/vacation-rental)). The package does not check this.

## Ratings of employers

Use `EmployerAggregateRatingJsonLdBuilder` on a page where users rate one company as a place to work:

```php
use Maatify\Seo\JsonLd\Builder\EmployerAggregateRatingJsonLdBuilder;

$rating = (new EmployerAggregateRatingJsonLdBuilder())
    ->setItemReviewed(['name' => 'Example Company', 'sameAs' => 'https://example.com'])
    ->setRatingValue(4.2)
    ->setRatingCount(310);
```

Google requires the company, the value, and one of `ratingCount` or `reviewCount`. It assumes a scale from 1 to 5, so set `setBestRating()` and `setWorstRating()` for another scale. The ratings must come from users of the site and be visible on the page ([employer rating](https://developers.google.com/search/docs/appearance/structured-data/employer-rating)). The package does not check this.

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

## Flashcards

Use `QuizJsonLdBuilder` for a page of flashcards that teach one subject:

```php
use Maatify\Seo\JsonLd\Builder\QuizJsonLdBuilder;

$quiz = (new QuizJsonLdBuilder())
    ->setAbout('Cell transport')
    ->addEducationalAlignment('educationalSubject', 'Biology')
    ->addEducationalAlignment('educationalLevel', 'Fifth grade')
    ->addFlashcard('What surrounds a cell?', 'The cell membrane')
    ->addFlashcard('What holds the DNA of a cell?', 'The nucleus');
```

Google reads only questions of the type `Flashcard`, which `addFlashcard()` writes, and they must be visible on the page ([education Q&A](https://developers.google.com/search/docs/appearance/structured-data/education-qa)). The package does not check this. For one question with answers from users, use `QAPageJsonLdBuilder`.

## Math solvers

Use `MathSolverJsonLdBuilder` on the home page of a tool that solves math problems step by step. Google puts the expression of the user in the URL:

```php
use Maatify\Seo\JsonLd\Builder\MathSolverJsonLdBuilder;

$solver = (new MathSolverJsonLdBuilder())
    ->setName('Example Solver')
    ->setUrl('https://example.com/')
    ->setUsageInfo('https://example.com/privacy')
    ->setInLanguage('en')
    ->addSolveMathAction('https://example.com/solve?q={math_expression_string}', ['Polynomial Equation', 'Derivative']);
```

Google requires the URL, the privacy policy, and at least one action, and the solution must be open without a login. Its [math solver](https://developers.google.com/search/docs/appearance/structured-data/math-solvers) page lists the problem types and the forms of the expressions. The package does not check this.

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

## Parts to read aloud

`setSpeakable()` on `ArticleJsonLdBuilder` and `WebPageJsonLdBuilder` names the parts that a voice assistant can read
aloud, as CSS selectors. Google offers this as a beta, for English content in the United States
([speakable](https://developers.google.com/search/docs/appearance/structured-data/speakable)):

```php
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;

$article = ArticleJsonLdBuilder::newsArticle()
    ->setHeadline('A short report')
    ->setSpeakable(['.headline', '.summary']);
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

A schema that JSON cannot hold, such as one with text that is not valid UTF-8, or a builder that contains itself, throws
`JsonLdBuildException`. It is not a `SeoInvalidArgumentException`; `SeoExceptionInterface` catches both. To shorten a text, use
`mb_substr()`, because `substr()` can cut a character in half.

## Optional Spatie schema adapter

If your project utilizes the popular `spatie/schema-org` package, the SEO library provides an optional adapter (`SpatieSchemaAdapter`) to convert Spatie schema objects into native `JsonLdSchemaDTO` objects.

**Note:** The `spatie/schema-org` dependency is strictly optional and not required by the Maatify SEO library. It is provided via `composer suggest`.

With `FluentSeoBuilder`, pass the Spatie object to `spatieSchema($object)`, which uses this adapter.

```php
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\JsonLd\Adapter\Spatie\SpatieSchemaAdapter;

// Same local toArray() example values as schema-output.php.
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
