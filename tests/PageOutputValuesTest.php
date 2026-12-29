<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\AggregateOfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\BookJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\CourseJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\EventJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ServiceJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\SoftwareApplicationJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\BreadcrumbItemDTO;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\DTO\OrganizationSchemaDTO;
use Maatify\Seo\JsonLd\DTO\WebPageSchemaDTO;
use Maatify\Seo\JsonLd\DTO\WebsiteSchemaDTO;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;
use Maatify\Seo\Metadata\DTO\SocialDefaultsDTO;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\Builder\SocialPreviewBuilder;
use Maatify\Seo\Social\Builder\TwitterCardBuilder;
use Maatify\Seo\Social\ValueObject\SocialImage;

/*
 * Blank values, gaps in lists, and spaces around a URL come from forms and databases, so they give the same page as clean values.
 */

function pageOutputAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

/** @param callable(): mixed $call */
function pageOutputAssertRefused(string $label, string $text, callable $call): void
{
    $message = 'no exception';
    try {
        $call();
    } catch (SeoInvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }
    pageOutputAssertSame("{$label}: {$message}", true, str_contains($message, $text));
}

/**
 * @param array<string, mixed> $data
 * @param array<string, mixed> $options
 */
function pageOutputProduct(array $data, array $options = []): SeoPagePresetOutputDTO
{
    return SeoPagePresetFactory::product('A mug', null, ['name' => 'A mug'] + $data, $options);
}

/** @param array<string, mixed> $options */
function pageOutputCanonical(array $options): ?string
{
    return SeoPagePresetFactory::generic('A mug', null, $options)->metaTags->canonicalUrl;
}

// Robots rules from the builder of the package.
$page = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())->title('A mug');
$rules = (new MetaRobotsBuilder())->noIndex()->maxSnippet(50);
$metaTags = $page()->robots($rules)->crawlerRobots('bingbot', (new MetaRobotsBuilder())->noArchive())->buildMetaTags();
pageOutputAssertSame('robots builder', $rules->build(), $metaTags->robots);
pageOutputAssertSame('robots builder of one crawler', [['name' => 'bingbot', 'content' => 'noarchive']], $metaTags->crawlerRobots);
pageOutputAssertRefused('robots builder without a rule', '[robots]', static fn() => $page()->robots(new MetaRobotsBuilder()));

// Blank social values.
$blankImage = new SocialImage(' ', width: 5, alt: 'A mug');
pageOutputAssertSame('blank Open Graph values', '', (new OpenGraphBuilder())->setTitle('')->setUrl(' ')->setLocale("\u{A0}")->setImage($blankImage)->toHtml());
pageOutputAssertSame('blank Twitter values', '', (new TwitterCardBuilder())->setCard('')->setTitle(' ')->setImage($blankImage)->setPlayer(' ')->setPlayerWidth(480)->setPlayerHeight(300)->toHtml());
pageOutputAssertSame('blank image of both networks', '', (new SocialPreviewBuilder())->setImage($blankImage)->toHtml());
pageOutputAssertSame('text for the Open Graph image', ['twitter:image:alt'], array_column((new TwitterCardBuilder())->setImageAlt('A mug')->toArray(), 'name'));
pageOutputAssertSame('blank image text', ['og:image', 'twitter:image'], array_column((new SocialPreviewBuilder())->setTitle('')->setDescription('')->setImage(new SocialImage('https://example.com/a.jpg', alt: ''))->toArray(), 'name'));
pageOutputAssertSame('a zero is not blank', ['0'], array_column((new OpenGraphBuilder())->setTitle('0')->toArray(), 'content'));
foreach ([0, -5] as $pixels) {
    pageOutputAssertRefused('player width', 'twitter:player:width', static fn() => (new TwitterCardBuilder())->setPlayerWidth($pixels));
    pageOutputAssertRefused('player height', 'twitter:player:height', static fn() => (new TwitterCardBuilder())->setPlayerHeight($pixels));
}

// A schema without `@context`.
$schema = ['@type' => 'Organization', 'name' => 'Shop'];
$withContext = ['@context' => 'https://schema.org'] + $schema;
foreach (['array' => $schema, 'DTO' => new JsonLdSchemaDTO($schema), 'array with a context' => $withContext] as $label => $given) {
    pageOutputAssertSame("schema(), {$label}", json_encode([$withContext]), json_encode($page()->schema($given)->buildPayload()->schemas));
    $schemas = SeoPagePresetFactory::generic('A mug', null, ['extraSchemas' => [3 => $given]])->schemas;
    pageOutputAssertSame("extraSchemas, {$label}", json_encode($withContext), json_encode(end($schemas)));
}
$ownContext = ['@context' => ['https://schema.org', ['shop' => 'https://example.com/ns#']]] + $schema;
pageOutputAssertSame('own context', json_encode([$ownContext]), json_encode($page()->schemas([2 => $ownContext])->buildPayload()->schemas));

// Offers.
$offers = [['price' => '5.00'], (new OfferJsonLdBuilder())->setPrice('6.00')];
$prices = static function (ProductJsonLdBuilder|AggregateOfferJsonLdBuilder $builder): array {
    $nodes = $builder->toArray()['offers'] ?? [];
    $nodes = is_array($nodes) && array_is_list($nodes) ? $nodes : [$nodes];

    return array_map(static fn(mixed $node): mixed => is_array($node) ? [$node['@type'] ?? null, $node['price'] ?? null] : $node, $nodes);
};
foreach ([ProductJsonLdBuilder::class, AggregateOfferJsonLdBuilder::class] as $class) {
    pageOutputAssertSame("{$class}: a list", [['Offer', '5.00'], ['Offer', '6.00']], $prices((new $class())->addOffer($offers)));
    pageOutputAssertSame("{$class}: a list with gaps after an offer", [['Offer', '4.00'], ['Offer', '5.00']], $prices((new $class())->addOffer(['price' => '4.00'])->addOffer([7 => $offers[0]])));
    pageOutputAssertSame("{$class}: one offer in a list", ['@type' => 'Offer', 'price' => '5.00'], array_reverse((array) ((new $class())->addOffer([$offers[0]])->toArray()['offers'] ?? [])));
    pageOutputAssertSame("{$class}: nothing", (new $class())->toArray(), (new $class())->addOffer([])->toArray());
}
foreach ([[], [[]]] as $nothing) {
    pageOutputAssertSame('adding nothing keeps the price', [['Offer', '9.00']], $prices((new ProductJsonLdBuilder())->setPrice('9.00')->addOffer($nothing)));
}
pageOutputAssertSame('an empty offer in a list is left out', [['Offer', '5.00']], $prices((new ProductJsonLdBuilder())->setOffers([], $offers[0])));
foreach ([ProductJsonLdBuilder::class, AggregateOfferJsonLdBuilder::class, BookJsonLdBuilder::class, CourseJsonLdBuilder::class, EventJsonLdBuilder::class, ServiceJsonLdBuilder::class, SoftwareApplicationJsonLdBuilder::class] as $class) {
    pageOutputAssertSame("{$class}: setOffers([]) removes the offers", (new $class())->toArray(), (new $class())->setOffers($offers)->setOffers([])->toArray());
    pageOutputAssertSame("{$class}: setOffers([[]]) removes the offers", (new $class())->toArray(), (new $class())->setOffers($offers)->setOffers([[]])->toArray());
}
pageOutputAssertSame('setPrice() after setOffers([])', [['Offer', '9.00']], $prices((new ProductJsonLdBuilder())->setOffers($offers)->setOffers([])->setPrice('9.00')));

// Ratings.
pageOutputAssertSame('a rating as text', ['@type' => 'AggregateRating', 'ratingValue' => '4.5', 'reviewCount' => 3], (new ProductJsonLdBuilder())->setAggregateRating('4.5', 3)->toArray()['aggregateRating']);
pageOutputAssertSame('a whole rating', ['@type' => 'AggregateRating', 'ratingValue' => 4.0, 'reviewCount' => 3], (new ProductJsonLdBuilder())->setAggregateRating(4, 3)->toArray()['aggregateRating']);
foreach (['4,5', '', 'good'] as $rating) {
    pageOutputAssertRefused("rating {$rating}", 'ratingValue', static fn() => (new ProductJsonLdBuilder())->setAggregateRating($rating, 3));
}
foreach (['bestRating', 'worstRating'] as $key) {
    foreach (['five', '5,0', true] as $limit) {
        pageOutputAssertRefused($key, "product.aggregateRating.{$key}", static fn() => pageOutputProduct(['aggregateRating' => ['ratingValue' => 4, 'reviewCount' => 3, $key => $limit]]));
    }
}

// Spaces around a URL, and gaps in a list.
$clean = pageOutputProduct(['image' => ['https://example.com/a.jpg', 'https://example.com/b.jpg']], ['imageUrl' => 'https://example.com/a.jpg', 'canonicalBaseUrl' => 'https://example.com', 'canonicalPath' => '/mug', 'breadcrumbs' => [['name' => 'Home', 'url' => 'https://example.com/']], 'alternateLocales' => ['en_US'], 'allowedQueryParams' => ['a']]);
$untidy = pageOutputProduct(['image' => [1 => " https://example.com/a.jpg\n", 4 => ['url' => "https://example.com/b.jpg\u{A0}"]]], ['imageUrl' => ' https://example.com/a.jpg', 'canonicalBaseUrl' => ' https://example.com ', 'canonicalPath' => '/mug', 'breadcrumbs' => [3 => ['name' => 'Home', 'url' => 'https://example.com/ ']], 'alternateLocales' => [2 => 'en_US'], 'allowedQueryParams' => [5 => 'a']]);
pageOutputAssertSame('spaces and gaps give the same page', json_encode($clean), json_encode($untidy));
pageOutputAssertSame('social defaults', 'https://example.com/a.jpg', (new SocialDefaultsDTO(imageUrl: ' https://example.com/a.jpg '))->imageUrl);
pageOutputAssertSame('Pinterest URLs', 'https://example.com/a', (new OpenGraphBuilder())->setProductRelatedUrls([' https://example.com/a '])->toArray()[0]['content']);
pageOutputAssertSame('color image', 'https://example.com/a.jpg', (new OpenGraphBuilder())->addProductColor('Hazel', 'brown', ' https://example.com/a.jpg')->toArray()[2]['content']);
pageOutputAssertSame('canonical base URL', 'https://example.com/a', (new CanonicalUrlBuilder(' https://example.com '))->setPath(' /a ')->build());
pageOutputAssertSame('canonical path alone', 'https://example.com/a', (new CanonicalUrlBuilder())->setPath(" https://example.com/a\n")->build());

// Canonical options without an effect.
foreach (['canonicalBaseUrl' => 'https://example.com', 'canonicalPath' => '/b', 'queryParams' => ['a' => '1'], 'allowedQueryParams' => ['a']] as $name => $value) {
    pageOutputAssertRefused("{$name} beside canonicalUrl", "[{$name}]", static fn() => pageOutputCanonical(['canonicalUrl' => 'https://example.com/a', $name => $value]));
}
pageOutputAssertSame('empty parts beside canonicalUrl', 'https://example.com/a', pageOutputCanonical(['canonicalUrl' => 'https://example.com/a', 'queryParams' => [], 'canonicalPath' => null]));
pageOutputAssertRefused('queryParams alone', '[queryParams]', static fn() => pageOutputCanonical(['queryParams' => ['a' => '1']]));
pageOutputAssertRefused('allowedQueryParams alone', '[allowedQueryParams]', static fn() => pageOutputCanonical(['allowedQueryParams' => ['a']]));

// The simple schema objects check their URLs.
foreach (['/a', 'example.com', 'mailto:a@example.com'] as $url) {
    pageOutputAssertRefused("WebPageSchemaDTO {$url}", '[url]', static fn() => new WebPageSchemaDTO('A', $url));
    pageOutputAssertRefused("BreadcrumbItemDTO {$url}", '[url]', static fn() => new BreadcrumbItemDTO('A', $url, 1));
    pageOutputAssertRefused("WebsiteSchemaDTO {$url}", '[url]', static fn() => new WebsiteSchemaDTO('A', $url));
    pageOutputAssertRefused("WebsiteSchemaDTO search {$url}", '[searchUrlTemplate]', static fn() => new WebsiteSchemaDTO('A', 'https://example.com', $url));
    pageOutputAssertRefused("OrganizationSchemaDTO {$url}", '[url]', static fn() => new OrganizationSchemaDTO('A', $url));
    pageOutputAssertRefused("OrganizationSchemaDTO logo {$url}", '[logoUrl]', static fn() => new OrganizationSchemaDTO('A', logoUrl: $url));
    pageOutputAssertRefused("OrganizationSchemaDTO sameAs {$url}", '[sameAsUrls]', static fn() => new OrganizationSchemaDTO('A', sameAsUrls: ['https://example.com', $url]));
}
pageOutputAssertSame('search template', ['@type' => 'SearchAction', 'target' => 'https://example.com/s?q={search_term_string}', 'query-input' => 'required name=search_term_string'], (new WebsiteSchemaDTO('A', 'https://example.com', ' https://example.com/s?q={search_term_string}'))->jsonSerialize()['potentialAction'] ?? null);

echo "Page output value tests passed\n";
