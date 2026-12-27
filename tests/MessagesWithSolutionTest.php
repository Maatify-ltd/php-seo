<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoExceptionInterface;
use Maatify\Seo\JsonLd\Builder\OfferJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\UpdateAdminRedirectCommand;
use Maatify\Seo\Sitemap\DTO\SitemapVideoDTO;

/*
 * These messages say what to do, not only that the value is wrong.
 */

$target = 'must not be empty: a redirect with status 302 needs a target. For a page that is gone, use status 410 without a target.';
/** @var array<string, array{callable(): mixed, string}> $cases */
$cases = [
    'another status' => [static fn() => new CreateRedirectCommand('page', 1, '/old', 'page', '1', 308), 'HTTP status [308] is invalid for SEO redirects. Use one of 301, 302, 307, 410.'],
    'a redirect without a target type' => [static fn() => new CreateRedirectCommand('page', 1, '/old', null, '1', 302), "Field [targetEntityType] {$target}"],
    'a redirect without a target ID' => [static fn() => new UpdateRedirectCommand(1, 'page', ' ', 302), "Field [targetEntityId] {$target}"],
    'an admin redirect without a target' => [static fn() => new CreateAdminRedirectCommand('page', 1, '/old', null, null, 302), "Field [targetEntityType] {$target}"],
    'an admin update without a target' => [static fn() => new UpdateAdminRedirectCommand(1, 'page', null, 302), "Field [targetEntityId] {$target}"],
    'a video without a URL' => [static fn() => new SitemapVideoDTO('https://example.com/a.jpg', 'Title', 'Text'), 'Field [contentLoc] must not be empty: a video needs contentLoc, the URL of the video file, or playerLoc, the URL of its player.'],
    'a price after offers' => [static fn() => (new ProductJsonLdBuilder())->setOffers((new OfferJsonLdBuilder())->setPrice(5))->setPrice('5'), 'Cannot set the offer field [price] after setOffers() or addOffer(). Set it on the OfferJsonLdBuilder that you pass to them, or use only the offer methods of this builder.'],
    'one schema in schemas()' => [static fn() => (new FluentSeoBuilder())->schemas(['@type' => 'WebPage']), 'Field [schemas] must be a list of schemas. For one schema, use schema().'],
];
foreach ($cases as $label => [$call, $expected]) {
    try {
        $call();
        $actual = 'nothing thrown';
    } catch (SeoExceptionInterface $exception) {
        $actual = $exception->getMessage();
    }
    if ($actual !== $expected) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: {$expected}\nActual: {$actual}\n");
        exit(1);
    }
}

echo "Messages with solution tests passed\n";
