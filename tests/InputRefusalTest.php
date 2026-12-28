<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\CollectionPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\DatasetJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\FAQPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\HowToJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ItemListJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\MovieJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\MusicAlbumJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\PersonJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\RecipeJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\SearchResultsPageJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Enum\OfferItemConditionEnum;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Social\ValueObject\SocialVideo;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\DTO\SeoValidationIssueDTO;
use Maatify\Seo\Validation\Service\JsonLdSemanticValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;
use Maatify\Seo\Validation\Service\SeoMetaValidator;
use Maatify\Seo\Validation\Builder\SeoValidationReportBuilder;
use Maatify\Seo\Validation\Mapper\SeoValidationReportExporter;

function refusalAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAILED {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

/** Calls a method by name, because the wrong types here are on purpose. */
function refusalMessage(object $target, string $method, mixed ...$arguments): string
{
    try {
        (new ReflectionMethod($target, $method))->invoke($target, ...$arguments);
    } catch (SeoInvalidArgumentException $exception) {
        return $exception->getMessage();
    }

    return 'no exception';
}

/** @return list<string> */
function refusalIssues(mixed $jsonLd): array
{
    $issues = SeoMetaValidator::validate(['title' => 'A title that is long enough', 'description' => str_repeat('word ', 20), 'jsonLd' => $jsonLd])->issues;
    $jsonLdIssues = array_filter($issues, static fn(SeoValidationIssueDTO $issue): bool => str_starts_with((string) $issue->field, 'jsonLd'));

    return array_values(array_map(static fn(SeoValidationIssueDTO $issue): string => "{$issue->severity} {$issue->code} {$issue->field}", $jsonLdIssues));
}

// A value of a wrong type in a list.
foreach ([
    'article tags' => [new OpenGraphBuilder(), 'setArticleTags', [2026]],
    'article authors' => [new OpenGraphBuilder(), 'setArticleAuthors', [null]],
    'alternate locales' => [new OpenGraphBuilder(), 'setAlternateLocales', [null]],
    'images' => [new OpenGraphBuilder(), 'setImages', [null]],
    'product custom labels' => [new OpenGraphBuilder(), 'setProductCustomLabels', [1]],
    'itemListElement' => [new ItemListJsonLdBuilder(), 'setItems', [5]],
    'actor' => [new MovieJsonLdBuilder(), 'setActors', [1]],
    'distribution' => [new DatasetJsonLdBuilder(), 'setDistribution', ['file.csv']],
    'track' => [new MusicAlbumJsonLdBuilder(), 'setTracks', [1]],
    'recipeInstructions' => [new RecipeJsonLdBuilder(), 'setRecipeInstructions', [null]],
    'mainEntity' => [new FAQPageJsonLdBuilder(), 'setMainEntity', [null]],
    'image' => [new ArticleJsonLdBuilder(), 'setImages', [null]],
    'step' => [new HowToJsonLdBuilder(), 'setSteps', [5]],
    'recipeIngredient' => [new RecipeJsonLdBuilder(), 'setRecipeIngredient', ['Salt', null]],
    'sameAs' => [new PersonJsonLdBuilder(), 'setSameAs', [true]],
    'hasPart' => [new CollectionPageJsonLdBuilder(), 'setHasPart', [true]],
] as $field => [$builder, $method, $list]) {
    $message = refusalMessage($builder, $method, $list);
    refusalAssertSame("{$method}: {$message}", true, str_contains($message, $field));
}
refusalAssertSame('search results', true, str_contains(refusalMessage(new SearchResultsPageJsonLdBuilder(), 'setItemListElement', [1]), 'itemListElement'));

// Values that JSON-LD can hold in place of a text stay as given.
$term = ['@type' => 'DefinedTerm', 'name' => 'SEO'];
foreach ([
    'numbers' => [[1, 2.5], [1, 2.5]],
    'a schema object' => [[new JsonLdSchemaDTO($term)], [$term]],
    'an enum case' => [[OfferItemConditionEnum::NewCondition], ['https://schema.org/NewCondition']],
    'one node' => [[...$term, 'isAccessibleForFree' => true, 'inDefinedTermSet' => new JsonLdSchemaDTO($term)], [...$term, 'isAccessibleForFree' => true, 'inDefinedTermSet' => $term]],
] as $label => [$value, $expected]) {
    $article = new ArticleJsonLdBuilder();
    refusalAssertSame($label, 'no exception', refusalMessage($article, 'setKeywords', $value));
    $written = json_decode(json_encode($article, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    refusalAssertSame($label, $expected, is_array($written) ? $written['keywords'] ?? null : null);
}

// Sizes and labels.
refusalAssertSame('image width', true, str_contains(refusalMessage(new ReflectionClass(SocialImage::class), 'newInstance', 'https://example.com/a.jpg', null, null, -1), 'image width'));
refusalAssertSame('image height', true, str_contains(refusalMessage(new ReflectionClass(SocialImage::class), 'newInstance', 'https://example.com/a.jpg', null, null, null, 0), 'image height'));
foreach (['width', 'height'] as $size) {
    try {
        new SocialVideo('https://example.com/a.mp4', ...[$size => 0]);
        $message = 'no exception';
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    refusalAssertSame("video {$size}", true, str_contains($message, "video {$size}"));
}
refusalAssertSame('six labels', true, str_contains(refusalMessage(new OpenGraphBuilder(), 'setProductCustomLabels', ['a', 'b', 'c', 'd', 'e', 'f']), 'at most 5'));
$labels = new OpenGraphBuilder();
refusalMessage($labels, 'setProductCustomLabels', ['season' => 'summer', 7 => 'sale']);
refusalAssertSame('labels are numbered from 0', "<meta property=\"product:custom_label_0\" content=\"summer\">\n<meta property=\"product:custom_label_1\" content=\"sale\">", $labels->toHtml());

// A preset names the option that is wrong.
foreach (['canonicalUrl' => ['canonicalUrl' => '/a'], 'canonicalBaseUrl and canonicalPath' => ['canonicalPath' => '/a']] as $field => $options) {
    try {
        SeoPagePresetFactory::generic('Title', 'Description', $options);
        $message = 'no exception';
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    refusalAssertSame("preset: {$message}", true, str_contains($message, "[{$field}]"));
}

// Adding to a list keeps the order of the properties, and a copy of the builder keeps its own list.
$list = (new ItemListJsonLdBuilder())->addItem('https://example.com/1')->setName('Items');
$copy = clone $list;
$list->addItem('https://example.com/2');
refusalAssertSame('the order and the copy', [['@context', '@type', 'itemListElement', 'name'], 2, 1], [
    array_keys($list->toArray()),
    count((array) $list->toArray()['itemListElement']),
    count((array) $copy->toArray()['itemListElement']),
]);

// A list that set() wrote gets its default types with the next question, and a copy keeps its own list.
$faq = (new FAQPageJsonLdBuilder())->addQuestion('A', 'a');
$faqCopy = clone $faq;
$faq->set('mainEntity', [['name' => 'B']])->addQuestion('C', 'c');
$faqCopy->addQuestion('D', 'd');
$names = static fn(FAQPageJsonLdBuilder $page): array => array_map(static fn(mixed $question): string => is_array($question) ? json_encode([$question['@type'] ?? null, $question['name'] ?? null], JSON_THROW_ON_ERROR) : '', (array) $page->toArray()['mainEntity']);
refusalAssertSame('questions', [['["Question","B"]', '["Question","C"]'], ['["Question","A"]', '["Question","D"]']], [$names($faq), $names($faqCopy)]);

// Long lists. Copying or normalizing the whole list on every call takes far longer than this limit.
$items = new ItemListJsonLdBuilder();
$questions = new FAQPageJsonLdBuilder();
$steps = new HowToJsonLdBuilder();
foreach ([
    'addItem()' => [40_000, static fn(): object => $items->addItem('https://example.com/1')],
    'addQuestion()' => [5_000, static fn(): object => $questions->addQuestion('Question', 'Answer')],
    'addStep()' => [10_000, static fn(): object => $steps->addStep('Step')],
] as $method => [$times, $add]) {
    $start = hrtime(true);
    for ($i = 0; $i < $times; $i++) {
        $add();
    }
    $seconds = (hrtime(true) - $start) / 1e9;
    refusalAssertSame("{$method} stays fast: {$seconds}", true, $seconds < 5);
}

// Bytes that are not UTF-8 do not stop the JSON of a report.
$json = SeoValidationReportExporter::toJson(SeoValidationReportBuilder::build([
    'title' => 'A title that is long enough',
    'robots' => "noindex, b\xFFd",
    'crawlerRobots' => ["bot\xFE" => "x\xFF"],
    'jsonLd' => ['@context' => 'https://schema.org', '@type' => 'Thing', "a\xFF" => ['name' => 'x']],
]));
refusalAssertSame('the bytes are encoded', [true, true, true], [str_contains($json, 'b%FFd'), str_contains($json, 'bot%FE'), str_contains($json, 'a%FF')]);

// A nested node without a type is a warning.
$group = ['@context' => 'https://schema.org', '@type' => 'ProductGroup', 'name' => 'Shirt', 'productGroupID' => '1'];
refusalAssertSame('a variant with only a URL', ['warning json_ld_missing_type jsonLd.hasVariant.0.@type'], refusalIssues([...$group, 'hasVariant' => [['url' => 'https://example.com/b']]]));
refusalAssertSame('a node of its own', ['error json_ld_missing_type jsonLd.@type'], refusalIssues(['@context' => 'https://schema.org', 'name' => 'x']));
$textProperties = (new ReflectionClassConstant(JsonLdSemanticValidator::class, 'TEXT_PROPERTIES'))->getValue();
$textProperties = is_array($textProperties) ? array_values(array_filter($textProperties, is_string(...))) : [];
foreach (['mpn', 'name', 'isbn', 'currency', 'openingHours', 'url', 'telephone'] as $property) {
    refusalAssertSame("{$property} holds only text", true, in_array($property, $textProperties, true));
}
foreach ($textProperties as $property) {
    refusalAssertSame("a node in {$property}", ["error json_ld_missing_type jsonLd.{$property}.@type"], refusalIssues(['@context' => 'https://schema.org', '@type' => 'Thing', $property => ['a' => 1]]));
}
foreach ([
    'jsonLd.price' => ['@type' => 'Offer', 'price' => ['amount' => 5]],
    'jsonLd.ratingValue' => ['@type' => 'AggregateRating', 'ratingValue' => ['a' => 1]],
    'jsonLd.headline' => ['@type' => 'Article', 'headline' => ['x' => 'y']],
    'jsonLd.startDate.1' => ['@type' => 'Event', 'startDate' => ['2026-01-01', ['a' => 1]]],
    'jsonLd.sameAs.@list.0' => ['@type' => 'Person', 'sameAs' => ['@list' => [['a' => 1]]]],
] as $field => $node) {
    refusalAssertSame("a node in place of text at {$field}", ["error json_ld_missing_type {$field}.@type"], refusalIssues(['@context' => 'https://schema.org'] + $node));
}
refusalAssertSame('a price in an offer without a type', [
    'warning json_ld_missing_type jsonLd.offers.@type',
    'error json_ld_missing_type jsonLd.offers.price.@type',
], refusalIssues(['@context' => 'https://schema.org', '@type' => 'Product', 'offers' => ['price' => ['a' => 1]]]));

// The name for AI training is not a crawler.
$robots = static fn(string $name): int => count((new Rfc9309RobotsValidator())->validate(new RobotsTxtValidationInputDTO("User-agent: *\nDisallow: /admin\n\nUser-agent: {$name}\nDisallow: /private\n"))->diagnostics);
refusalAssertSame('robots.txt groups', [1, 0], [$robots('examplebot'), $robots('__usage_ai-training')]);

echo "Input refusal tests passed\n";
