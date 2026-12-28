<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\BookJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\CollectionPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\CourseJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\DatasetJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\EventJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\FAQPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\HowToJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ItemListJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\LocalBusinessJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\MathSolverJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\MovieJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\MusicAlbumJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OrganizationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\PersonJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\RecipeJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\SearchResultsPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\SoftwareApplicationJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\VacationRentalJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ServiceJsonLdBuilder;
use Maatify\Seo\JsonLd\Enum\ItemAvailabilityEnum;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

/**
 * Calls a method as a caller without PHPStan can.
 *
 * @return array<string, mixed>
 */
function singleNodeCall(JsonLdBuilderInterface $builder, string $method, mixed ...$arguments): array
{
    (new ReflectionMethod($builder, $method))->invoke($builder, ...$arguments);

    return $builder->toArray();
}

function singleNodeAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

function singleNodeAssertThrows(string $label, callable $call): void
{
    try {
        $call();
    } catch (SeoInvalidArgumentException) {
        return;
    }

    throw new RuntimeException("Assertion failed: {$label} should throw.");
}

// One node is a list with that node, in every setter that takes a list.
$node = ['@type' => 'Thing', 'name' => 'A'];
foreach ([
    'recipeInstructions' => /** @param array<string, mixed>|list<array<string, mixed>> $value */ static fn(array $value) => (new RecipeJsonLdBuilder())->setRecipeInstructions($value),
    'actor' => /** @param array<string, mixed>|list<array<string, mixed>> $value */ static fn(array $value) => (new MovieJsonLdBuilder())->setActors($value),
    'track' => /** @param array<string, mixed>|list<array<string, mixed>> $value */ static fn(array $value) => (new MusicAlbumJsonLdBuilder())->setTracks($value),
    'step' => /** @param array<string, mixed>|list<array<string, mixed>> $value */ static fn(array $value) => (new HowToJsonLdBuilder())->setSteps($value),
    'mainEntity' => /** @param array<string, mixed>|list<array<string, mixed>> $value */ static fn(array $value) => (new FAQPageJsonLdBuilder())->setMainEntity($value),
    'itemListElement' => /** @param array<string, mixed>|list<array<string, mixed>> $value */ static fn(array $value) => (new ItemListJsonLdBuilder())->setItems($value),
    'hasPart' => /** @param array<string, mixed>|list<array<string, mixed>> $value */ static fn(array $value) => (new CollectionPageJsonLdBuilder())->setHasPart($value),
    'results' => /** @param array<string, mixed>|list<array<string, mixed>> $value */ static fn(array $value) => (new SearchResultsPageJsonLdBuilder())->setItemListElement($value),
] as $property => $set) {
    singleNodeAssertSame("{$property}: one node", $set([$node])->toArray(), $set($node)->toArray());
}
singleNodeAssertSame('one step', [['@type' => 'HowToStep', 'text' => 'Mix']], (new RecipeJsonLdBuilder())->setRecipeInstructions(['@type' => 'HowToStep', 'text' => 'Mix'])->get('recipeInstructions'));

// Nodes get a type, and text stays text.
$image = ['url' => 'https://example.com/a.jpg'];
$typedImage = [...$image, '@type' => 'ImageObject'];
foreach ([ArticleJsonLdBuilder::class, BookJsonLdBuilder::class, EventJsonLdBuilder::class, HowToJsonLdBuilder::class, LocalBusinessJsonLdBuilder::class, MovieJsonLdBuilder::class, MusicAlbumJsonLdBuilder::class, PersonJsonLdBuilder::class, ProductJsonLdBuilder::class, RecipeJsonLdBuilder::class, VacationRentalJsonLdBuilder::class] as $class) {
    singleNodeAssertSame("{$class}: image", [$typedImage, 'https://example.com/b.jpg'], (new $class())->setImage([$image, 'https://example.com/b.jpg'])->get('image'));
    singleNodeAssertSame("{$class}: image URL", 'https://example.com/b.jpg', (new $class())->setImage('https://example.com/b.jpg')->get('image'));
    singleNodeAssertThrows("{$class}: null in the images", static fn() => (new $class())->setImage([null, 'https://example.com/b.jpg']));
}
singleNodeAssertSame('step image', [['@type' => 'HowToStep', 'name' => 'S', 'image' => $typedImage]], (new HowToJsonLdBuilder())->addStep('S', image: $image)->get('step'));
singleNodeAssertSame('cost', ['currency' => 'USD', 'value' => '5', '@type' => 'MonetaryAmount'], (new HowToJsonLdBuilder())->setEstimatedCost(['currency' => 'USD', 'value' => '5'])->get('estimatedCost'));
singleNodeAssertSame('screenshot', $typedImage, (new SoftwareApplicationJsonLdBuilder())->setScreenshot($image)->get('screenshot'));
singleNodeAssertSame('license', ['name' => 'L', '@type' => 'CreativeWork'], (new DatasetJsonLdBuilder())->setLicense(['name' => 'L'])->get('license'));
singleNodeAssertSame('organization logo', $typedImage, (new OrganizationJsonLdBuilder())->setLogo($image)->get('logo'));
singleNodeAssertSame('business logo', $typedImage, (new LocalBusinessJsonLdBuilder())->setLogo($image)->get('logo'));
singleNodeAssertSame('size', ['name' => 'XL', 'sizeSystem' => 'US', '@type' => 'SizeSpecification'], (new ProductJsonLdBuilder())->setSize(['name' => 'XL', 'sizeSystem' => 'US'])->get('size'));
singleNodeAssertSame('text size', 'XL', (new ProductJsonLdBuilder())->setSize('XL')->get('size'));
singleNodeAssertSame('half servings', 4.5, (new RecipeJsonLdBuilder())->setRecipeYield(4.5)->get('recipeYield'));
singleNodeAssertThrows('unknown object', static fn() => (new ArticleJsonLdBuilder())->setAuthor([new stdClass()]));
singleNodeAssertThrows('null servings', static fn() => singleNodeCall(new RecipeJsonLdBuilder(), 'setRecipeYield', [null, 4]));
singleNodeAssertSame('step images', [$typedImage, $typedImage], [
    ...array_column((array) (new HowToJsonLdBuilder())->setSteps([['name' => 'S', 'image' => $image]])->get('step'), 'image'),
    ...array_column((array) (new RecipeJsonLdBuilder())->addRecipeInstruction(['text' => 'S', 'image' => $image])->get('recipeInstructions'), 'image'),
]);
singleNodeAssertSame('one image for setImages()', $typedImage, singleNodeCall(new ArticleJsonLdBuilder(), 'setImages', $image)['image'] ?? null);
singleNodeAssertSame('images with gaps', ['a', 'b'], (new ArticleJsonLdBuilder())->setImages([1 => 'a', 3 => 'b'])->get('image'));
singleNodeAssertSame('suggested answer', [['name' => 'Q', 'suggestedAnswer' => ['@type' => 'Answer', 'text' => 'A'], '@type' => 'Question']], (new FAQPageJsonLdBuilder())->addQuestionArray(['name' => 'Q', 'suggestedAnswer' => 'A'])->get('mainEntity'));
singleNodeAssertSame('servings', 4, (new RecipeJsonLdBuilder())->setRecipeYield(4)->get('recipeYield'));
singleNodeAssertSame('text answer', [['name' => 'Q', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'A'], '@type' => 'Question']], (new FAQPageJsonLdBuilder())->addQuestionArray(['name' => 'Q', 'acceptedAnswer' => 'A'])->get('mainEntity'));

// Values that no list of nodes can hold.
singleNodeAssertThrows('null author', static fn() => (new ArticleJsonLdBuilder())->setAuthor(['A', null]));
singleNodeAssertThrows('boolean seller', static fn() => (new OfferJsonLdBuilder())->setSeller([true]));
singleNodeAssertThrows('null question type', static fn() => singleNodeCall(new MathSolverJsonLdBuilder(), 'addSolveMathAction', 'https://example.com/?q={math_expression_string}', [null, 'X']));
singleNodeAssertSame('enum in a list', [ItemAvailabilityEnum::InStock], (new ServiceJsonLdBuilder())->setAreaServed([ItemAvailabilityEnum::InStock])->get('areaServed'));
$action = singleNodeCall(new MathSolverJsonLdBuilder(), 'addSolveMathAction', 'https://example.com/?q={math_expression_string}', ['a' => 'X', 'b' => 'Y'])['potentialAction'] ?? null;
singleNodeAssertSame('question types with string keys', ['X', 'Y'], is_array($action) && is_array($action[0]) ? $action[0]['eduQuestionType'] : null);

// Steps inside a container and a section.
$step = ['name' => 'S', 'image' => $image];
$typedStep = ['name' => 'S', 'image' => $typedImage, '@type' => 'HowToStep'];
$section = ['@type' => 'HowToSection', 'name' => 'Part'];
foreach ([
    'step list' => [['@list' => [$step]], ['@list' => [$typedStep]]],
    'section' => [$section + ['itemListElement' => [$step, 'text']], $section + ['itemListElement' => [$typedStep, 'text']]],
    'section with one step' => [$section + ['itemListElement' => $step], $section + ['itemListElement' => $typedStep]],
] as $label => [$given, $expected]) {
    singleNodeAssertSame("how-to {$label}", [$expected], (new HowToJsonLdBuilder())->setSteps([$given])->get('step'));
    singleNodeAssertSame("recipe {$label}", [$expected], (new RecipeJsonLdBuilder())->addRecipeInstruction($given)->get('recipeInstructions'));
}
foreach ([null, new stdClass()] as $item) {
    singleNodeAssertThrows('section item', static fn() => (new HowToJsonLdBuilder())->setSteps([$section + ['itemListElement' => [$item]]]));
}
$section['itemListElement'] = [&$section];
try {
    (new HowToJsonLdBuilder())->setSteps([$section]);
    throw new RuntimeException('Assertion failed: a section that contains itself should throw.');
} catch (JsonLdBuildException) {
}

// Reviews and ratings.
$review = ['reviewBody' => 'Good'];
foreach ([BookJsonLdBuilder::class, CourseJsonLdBuilder::class, EventJsonLdBuilder::class, RecipeJsonLdBuilder::class] as $class) {
    singleNodeAssertSame("{$class}: review", [[...$review, '@type' => 'Review']], (new $class())->setReview([$review])->get('review'));
    singleNodeAssertSame("{$class}: rating", ['ratingValue' => 4, '@type' => 'AggregateRating'], (new $class())->setAggregateRating(['ratingValue' => 4])->get('aggregateRating'));
}

// An address without a value, and a list item with its type in a list.
foreach ([OrganizationJsonLdBuilder::class, LocalBusinessJsonLdBuilder::class, PersonJsonLdBuilder::class] as $class) {
    singleNodeAssertSame("{$class}: no address", false, (new $class())->setPostalAddress(streetAddress: 'S')->setPostalAddress()->has('address'));
    singleNodeAssertSame("{$class}: blank parts", ['@type' => 'PostalAddress', 'addressCountry' => 'EG'], (new $class())->setPostalAddress(streetAddress: ' ', addressCountry: 'EG')->get('address'));
    singleNodeAssertSame("{$class}: address", ['@type' => 'PostalAddress', 'streetAddress' => 'S'], (new $class())->setPostalAddress(streetAddress: 'S')->get('address'));
}
foreach ([['ListItem'], ['ListItem', 'Thing']] as $type) {
    $item = ['@type' => $type, 'url' => 'https://example.com'];
    singleNodeAssertSame('list item', [[...$item, 'position' => 1]], (new ItemListJsonLdBuilder())->addItem($item)->get('itemListElement'));
    singleNodeAssertSame('search result', ['@type' => 'ItemList', 'itemListElement' => [[...$item, 'position' => 1]]], (new SearchResultsPageJsonLdBuilder())->addResult($item)->toArray()['mainEntity']);
}

// The renderer.
$renderer = new JsonLdScriptRenderer();
singleNodeAssertSame('nothing to write', '', $renderer->render(null) . $renderer->render([]) . $renderer->render([null, []]));
foreach ([(object) $node, [(object) $node], new ArrayObject([$node]), 'text', false] as $value) {
    singleNodeAssertThrows('render ' . get_debug_type($value), static fn() => $renderer->render($value));
}
$gaps = ['@type' => 'Thing', 'about' => ['@type' => 'Thing', 'sameAs' => [1 => 'a', 3 => 'b']]];
$expected = '<script type="application/ld+json">{"@type":"Thing","about":{"@type":"Thing","sameAs":["a","b"]}}</script>';
singleNodeAssertSame('gaps in an array', $expected, $renderer->render($gaps));
singleNodeAssertSame('gaps in a list of arrays', $expected, $renderer->render([4 => $gaps]));
singleNodeAssertSame('gaps in a builder', ['@type' => 'Thing', 'sameAs' => ['a', 'b']], (new ProductJsonLdBuilder())->set('about', $gaps['about'])->toArray()['about']);

$loop = ['@type' => 'Thing'];
$loop['about'] = &$loop;
try {
    $renderer->render($loop);
    throw new RuntimeException('Assertion failed: an array that contains itself should throw.');
} catch (JsonLdBuildException) {
}

// The validator reads gaps as the renderer does.
$question = static fn(int $number): array => ['@type' => 'Question', 'name' => "Q{$number}", 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'A']];
foreach ([
    ['@type' => 'FAQPage', 'mainEntity' => [1 => $question(1), 3 => $question(2)]],
    ['@type' => [1 => 'Product', 3 => 'Thing'], 'offers' => [2 => ['@type' => 'Offer', 'price' => 1]]],
    ['@graph' => [1 => ['@type' => 'Thing'], 3 => ['@type' => 'Thing']]],
] as $schema) {
    $issues = SeoMetaValidator::validate(['title' => 'A title that is long enough', 'description' => str_repeat('word ', 20), 'jsonLd' => ['@context' => 'https://schema.org'] + $schema])->issues;
    singleNodeAssertSame('no issue for gaps', [], $issues);
}

echo "JSON-LD single node and gaps tests passed\n";
