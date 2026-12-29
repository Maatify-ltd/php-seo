<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\JsonLd\Adapter\Spatie\SpatieSchemaAdapter;

// 1. Array Schema
$arraySchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => 'My Company',
    'url' => 'https://example.com',
];

// 2. JsonLdSchemaDTO
$dtoSchema = new JsonLdSchemaDTO([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => 'My Website',
    'url' => 'https://example.com',
]);

// 3. Stands in for an object of spatie/schema-org, so that this example runs without that package
final class FakeSpatieSchema
{
    /** @return array<string, string> */
    public function toArray(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Person',
            'name' => 'John Doe',
        ];
    }
}
$spatieObject = new FakeSpatieSchema();
$adapter = new SpatieSchemaAdapter();
$adaptedSpatieDto = $adapter->toJsonLdSchemaDTO($spatieObject);

$renderer = new JsonLdScriptRenderer();

echo "--- An array ---\n" . $renderer->render($arraySchema) . "\n\n";
echo "--- A JsonLdSchemaDTO ---\n" . $renderer->render($dtoSchema) . "\n\n";
echo "--- An object of spatie/schema-org ---\n" . $renderer->render($adaptedSpatieDto) . "\n\n";

// 4. All of them on one page
$allSchemas = [$arraySchema, $dtoSchema, $adaptedSpatieDto];
$multiSchemaOutput = '';
foreach ($allSchemas as $schema) {
    $multiSchemaOutput .= $renderer->render($schema) . "\n";
}

echo "--- All of them ---\n" . trim($multiSchemaOutput) . "\n";
