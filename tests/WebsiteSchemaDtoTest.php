<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\DTO\WebsiteSchemaDTO;

function websiteSchemaAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$site = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'My Shop', 'url' => 'https://example.com/'];
websiteSchemaAssertSame('a site', $site, (new WebsiteSchemaDTO(' My Shop ', ' https://example.com/ '))->jsonSerialize());
websiteSchemaAssertSame('a site with a search', $site + ['potentialAction' => [
    '@type' => 'SearchAction',
    'target' => 'https://example.com/?q={search_term_string}',
    'query-input' => 'required name=search_term_string',
]], (new WebsiteSchemaDTO('My Shop', 'https://example.com/', ' https://example.com/?q={search_term_string} '))->jsonSerialize());

foreach (['name' => [' ', 'https://example.com/', null], 'url' => ['My Shop', '', null], 'searchUrlTemplate' => ['My Shop', 'https://example.com/', ' ']] as $field => [$name, $url, $search]) {
    try {
        new WebsiteSchemaDTO($name, $url, $search);
        websiteSchemaAssertSame("a blank {$field}", 'an exception', 'no exception');
    } catch (SeoInvalidArgumentException $exception) {
        websiteSchemaAssertSame("a blank {$field}", true, str_contains($exception->getMessage(), "[{$field}]"));
    }
}

echo "WebsiteSchemaDTO tests passed\n";
