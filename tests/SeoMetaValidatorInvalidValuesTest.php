<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Validation\Service\SeoMetaValidator;

/*
 * A value that is present but wrong is reported, and the forms that Google accepts are not.
 */

/**
 * @param array<string, mixed> $meta
 * @return list<string>
 */
function invalidValuesIssues(array $meta): array
{
    $issues = [];
    foreach (SeoMetaValidator::validate((isset($meta['jsonLd']) ? ['jsonLd' => schemaWithContext($meta['jsonLd'])] : []) + $meta + ['title' => 'A page title of a good length', 'description' => str_repeat('A clear description. ', 4)])->issues as $issue) {
        $issues[] = $issue->code . ' ' . $issue->field;
    }

    return $issues;
}

/**
 * @param list<string> $expected
 * @param array<string, mixed> $meta
 */
function invalidValuesAssert(string $label, array $expected, array $meta): void
{
    $actual = invalidValuesIssues($meta);
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

// Robots: a typo leaves the page indexable.
foreach (['noidex', 'index, folow', ['noindx'], 'noindex nofolow', 'noindex; nofollow', 'max-snippet:50 noidex', 'max-image-preview: large folow'] as $robots) {
    invalidValuesAssert('robots ' . json_encode($robots), ['robots_unknown_directive robots'], ['robots' => $robots]);
}
foreach (['none, index' => 'index', 'all, noindex' => 'index', 'none, follow' => 'follow', 'nofollow all' => 'follow', 'index, noindex' => 'index'] as $robots => $kind) {
    foreach ([$robots, preg_split('/[ ,]+/', $robots), [$robots]] as $form) {
        invalidValuesAssert('robots ' . json_encode($form), ["robots_{$kind}_conflict robots"], ['robots' => $form]);
    }
}
invalidValuesAssert('robots with an entry of two directives', ['robots_index_conflict robots'], ['robots' => ['noindex, nofollow', 'index']]);
foreach (['index, follow, max-image-preview: none', ['index', 'max-image-preview : none'], 'none, noindex', 'all, index', 'index,follow', 'NOINDEX, NoFollow', 'noindex nofollow', 'none', 'noarchive', 'max-snippet:-1, max-image-preview: large , max-video-preview:0', 'noindex, unavailable_after: Friday, 25-Aug-26 15:00:00 UTC', ['noindex', 'max-snippet:50'], '', 'indexifembedded, noindex'] as $robots) {
    invalidValuesAssert('robots ' . json_encode($robots), [], ['robots' => $robots]);
}

// Social URLs must be absolute.
$og = ['title' => 'T', 'description' => 'D', 'image' => 'https://example.com/a.jpg'];
invalidValuesAssert('good Open Graph', [], ['openGraph' => $og]);
invalidValuesAssert('relative Open Graph image', ['invalid_og_image og:image'], ['openGraph' => ['image' => '/a.jpg'] + $og]);
invalidValuesAssert('one relative image in a list', ['invalid_og_image og:image'], ['openGraph' => ['image' => ['https://example.com/a.jpg', ['url' => 'b.jpg']]] + $og]);
invalidValuesAssert('relative Open Graph URL', ['invalid_og_url og:url'], ['openGraph' => $og + ['url' => '/a']]);
$twitter = ['card' => 'summary', 'title' => 'T', 'description' => 'D'];
invalidValuesAssert('good Twitter image', [], ['twitter' => $twitter + ['image' => 'https://example.com/a.jpg']]);
invalidValuesAssert('relative Twitter image', ['invalid_twitter_image twitter.image'], ['twitter' => $twitter + ['image' => 'a.jpg']]);

foreach (['noindex unavailable_after: 25 Jun 2026 15:00:00 PST', 'unavailable_after : Friday, 25-Jun-26', 'noindex max-snippet: 50, follow', 'max-snippet : -1'] as $robots) {
    invalidValuesAssert($robots, [], ['robots' => $robots]);
}
invalidValuesAssert('a typo before a date', ['robots_unknown_directive robots'], ['robots' => 'noidex unavailable_after: 25 Jun 2026']);

// JSON-LD literals.
$issue = static fn(string $field): array => ['json_ld_invalid_property jsonLd.' . $field];
$check = static function (string $type, string $property, mixed $value, bool $isValid) use ($issue): void {
    $node = ['@type' => $type, $property => $value];
    invalidValuesAssert("{$type}.{$property} " . json_encode($value), $isValid ? [] : $issue($property), ['jsonLd' => $node]);
};
foreach (['19,99 $', '1,234.56', '-5', -5, 'free', '19.'] as $price) {
    $check('Offer', 'price', $price, false);
}
foreach ([0, '0', 19.99, '19.99', '1200'] as $price) {
    $check('Offer', 'price', $price, true);
}
$check('AggregateOffer', 'lowPrice', '10 USD', false);
$check('UnitPriceSpecification', 'price', '10 USD', false);
foreach (['dollar', 'usd', '$', 'ج.م'] as $currency) {
    $check('Offer', 'priceCurrency', $currency, false);
}
$check('Offer', 'priceCurrency', 'EGP', true);
foreach (['yesterday', '01/02/2026', '2026-02-30', '2026-13-01', '2026-01-31 09:00:00', '2026-01-31T25:00'] as $date) {
    $check('Article', 'datePublished', $date, false);
}
foreach (['2026', '2026-01', '2026-01-31', '20260131', '2026-01-31T09:00', '2026-01-31T09:00:00Z', '2026-01-31T09:00:00.123+02:00', '20260131T090000Z', '2026-01-31T09:00:00+0200'] as $date) {
    $check('Article', 'datePublished', $date, true);
}
$check('Event', 'startDate', 'tomorrow', false);
$check('Article', 'datePublished', '2026-01-31T24:00:00Z', true);
$check('CreativeWork', 'expires', 'tomorrow', false);
foreach (['T24', 'T24:00', 'T240000', 'T24:00:00.000Z', 'T23:59:59+02:00'] as $time) {
    $check('Article', 'datePublished', '2026-01-31' . $time, true);
}
foreach (['T24:30:00Z', 'T24:00:01Z', 'T24:00:00.5Z', 'T25:00:00Z', 'T2430'] as $time) {
    $check('Article', 'datePublished', '2026-01-31' . $time, false);
}
$check('EmployerAggregateRating', 'ratingValue', 11, false);
$check('Offer', 'priceValidUntil', '31-12-2026', false);
foreach ([11, '11', 0, 'good', '4,5', '150%', '6/5'] as $rating) {
    $check('AggregateRating', 'ratingValue', $rating, false);
}
foreach ([5, '4.4', 1, '88%', '6/10', '6 / 10'] as $rating) {
    $check('AggregateRating', 'ratingValue', $rating, true);
}
invalidValuesAssert('an audience label', [], ['jsonLd' => ['@type' => 'Movie', 'contentRating' => ['@type' => 'Rating', 'ratingValue' => 'PG-13']]]);
invalidValuesAssert('a list of audience labels', [], ['jsonLd' => ['@type' => 'Movie', 'contentRating' => [['@type' => 'Rating', 'ratingValue' => 'PG-13']]]]);
foreach (['one' => 'D', 'a list' => [['@type' => 'Rating', 'ratingValue' => 'A+', 'bestRating' => 'A++', 'worstRating' => 'D']], 'a set' => ['@set' => [['@type' => 'Rating', 'ratingValue' => 'E']]]] as $label => $rating) {
    $rating = is_string($rating) ? ['@type' => 'Rating', 'ratingValue' => $rating] : $rating;
    invalidValuesAssert('a certification class, ' . $label, [], ['jsonLd' => ['@type' => 'Product', 'name' => 'Car', 'hasCertification' => ['@type' => 'Certification', 'name' => 'Vehicle_CO2_Class', 'certificationRating' => $rating]]]);
}
invalidValuesAssert('a wider scale', [], ['jsonLd' => ['@type' => 'Rating', 'ratingValue' => 11, 'bestRating' => '20']]);
invalidValuesAssert('a scale from zero', [], ['jsonLd' => ['@type' => 'Rating', 'ratingValue' => 0, 'worstRating' => 0]]);

// A limit without a valid value has no effect, and a plain rule takes no value.
foreach ([
    'max-snippet:abc' => ['robots_invalid_value robots'],
    'max-snippet' => ['robots_invalid_value robots'],
    'max-snippet:abc, max-snippet:abc' => ['robots_invalid_value robots'],
    'noindex, max-image-preview: huge, max-video-preview:1.5' => ['robots_invalid_value robots', 'robots_invalid_value robots'],
    'noindex:yes' => ['robots_unknown_directive robots'],
    'index, MAX-SNIPPET : -1, max-image-preview:Large, max-video-preview:0' => [],
    'max-snippet:50 nofollow' => [],
] as $robots => $expected) {
    invalidValuesAssert("robots {$robots}", $expected, ['robots' => $robots]);
}
invalidValuesAssert('robots of one crawler', ['robots_invalid_value crawlerRobots.bingbot'], ['crawlerRobots' => ['bingbot' => 'max-snippet:x']]);

// A blank value from a database says nothing.
invalidValuesAssert('blank values', [
    'json_ld_blank_value jsonLd.name',
    'json_ld_blank_value jsonLd.color.1',
    'json_ld_invalid_property jsonLd.offers.price',
    'json_ld_invalid_property jsonLd.offers.priceCurrency',
], ['jsonLd' => ['@type' => 'Product', 'name' => '', 'color' => ['red', ' '], 'offers' => ['@type' => 'Offer', 'price' => '', 'priceCurrency' => '']]]);
foreach (['', ' ', "\u{A0}", "\u{A0}\n"] as $blank) {
    invalidValuesAssert('blank name ' . json_encode($blank), ['json_ld_blank_value jsonLd.name'], ['jsonLd' => ['@type' => 'Product', 'name' => $blank]]);
}
foreach (['', "\u{A0}"] as $blank) {
    invalidValuesAssert('blank rating ' . json_encode($blank), ['json_ld_blank_value jsonLd.ratingValue'], ['jsonLd' => ['@type' => 'Rating', 'ratingValue' => $blank]]);
}
invalidValuesAssert('a blank headline', ['json_ld_blank_value jsonLd.headline'], ['jsonLd' => ['@type' => 'Article', '@id' => '', 'headline' => '', 'datePublished' => null]]);
invalidValuesAssert('a blank URL is reported once', ['json_ld_invalid_property jsonLd.url'], ['jsonLd' => ['@type' => 'Product', 'name' => 'Mug', 'url' => '']]);

// Nested nodes and lists are reported at their own path.
invalidValuesAssert('nested values', ['json_ld_invalid_property jsonLd.offers.1.price', 'json_ld_invalid_property jsonLd.aggregateRating.ratingValue'], ['jsonLd' => [
    '@type' => 'Product',
    'name' => 'Mug',
    'offers' => [['@type' => 'Offer', 'price' => '5'], ['@type' => 'Offer', 'price' => '5 $']],
    'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => 6],
]]);

echo "SEO meta validator invalid value tests passed\n";
