<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\Metadata\Builder\CanonicalUrlBuilder;

echo "--- Meta Robots Builder ---\n";

$robotsBuilder = new MetaRobotsBuilder();

// Example 1: Standard indexable page
$indexHtml = $robotsBuilder->index()->follow()->toHtml();
echo "Standard Indexable: \n" . $indexHtml . "\n\n";

// Example 2: Non-indexable search results page with snippet restrictions
$noIndexBuilder = new MetaRobotsBuilder();
$noIndexHtml = $noIndexBuilder
    ->noIndex()
    ->noFollow()
    ->noArchive() // Google no longer uses it. Bing does.
    ->maxSnippet(50)
    ->toHtml();
echo "Restricted Non-Indexable: \n" . $noIndexHtml . "\n\n";

// Example 3: A page that search engines drop after a date
$unavailableAfter = (new MetaRobotsBuilder())
    ->maxSnippet(50)
    ->unavailableAfter('31-Dec-2030 23:59:59 GMT');
echo "Leaves the results after a date: \n" . $unavailableAfter->toHtml() . "\n\n";

echo "--- Canonical URL Builder ---\n";

$canonicalBuilder = new CanonicalUrlBuilder('https://example.com');

// Example 1: Basic clean canonical URL
$basicCanonical = $canonicalBuilder
    ->setPath('/my-category/my-product')
    ->toHtml();

echo "Basic Canonical: \n" . $basicCanonical . "\n\n";

// Example 2: Page 3 of a list keeps its number, but the order and the session do not make a new page
$paginatedCanonicalBuilder = new CanonicalUrlBuilder('https://example.com');
$paginatedCanonical = $paginatedCanonicalBuilder
    ->setPath('/blog')
    ->setQueryParams(['page' => 3, 'sort' => 'recent', 'session_id' => '123456'])
    ->preserveQueryParams(['page']) // Drops sort and session_id
    ->toHtml();

echo "Paginated Canonical (filtered queries): \n" . $paginatedCanonical . "\n\n";
