<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\BreadcrumbJsonLdBuilder;

/*
 * addItems() names the wrong breadcrumb, and does not stop with a PHP warning or TypeError.
 */

$home = ['name' => 'Home', 'url' => 'https://example.com'];
$cases = [
    'items[1]' => [
        [$home, ['title' => 'Shoes', 'url' => 'https://example.com/shoes']],
        [$home, ['name' => ' ', 'url' => 'https://example.com/shoes']],
        [$home, ['name' => 5, 'url' => null]],
        [$home, ['name' => 'Shoes', 'url' => 5]],
        [$home, ['name' => 'Shoes', 'url' => ' ']],
        [$home, 'Shoes'],
    ],
    'items[Home]' => [['Home' => 'https://example.com']],
];
foreach ($cases as $field => $lists) {
    foreach ($lists as $items) {
        try {
            (new BreadcrumbJsonLdBuilder())->addItems($items);
            $message = null;
        } catch (SeoInvalidArgumentException $exception) {
            $message = $exception->getMessage();
        }
        if ($message !== "Field [{$field}] is invalid: Each breadcrumb needs an array with a `name` and a `url`, both strings. The last url may be null.") {
            fwrite(STDERR, 'Assertion failed for ' . json_encode($items) . ': ' . var_export($message, true) . "\n");
            exit(1);
        }
    }
}

$items = (new BreadcrumbJsonLdBuilder())->addItems([$home, ['name' => 'Shoes']])->toArray()['itemListElement'];
$expected = [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => 'https://example.com'],
    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Shoes'],
];
if ($items !== $expected) {
    fwrite(STDERR, 'Assertion failed: valid items: ' . var_export($items, true) . "\n");
    exit(1);
}

echo "Breadcrumb item tests passed\n";
