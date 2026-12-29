<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/in-memory-repositories.php';

use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;

// Rows of your two tables. The guide shows how to read them with the list services.
$seoOverrides = [
    [
        'entity_type' => 'product',
        'entity_id' => '123',
        'language_id' => 1,
        'meta_title' => 'Custom Product Title',
        'meta_description' => 'A custom description for product 123.',
    ],
];

$redirects = [
    [
        'entity_type' => 'product',
        'language_id' => 1,
        'requested_slug' => 'old-product-page',
        'target_entity_type' => 'product',
        'target_entity_id' => '123',
        'http_status' => 301,
    ],
];

$exportJson = json_encode(
    (new SeoMetadataExporter())->export($seoOverrides, $redirects),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
);
echo "--- Export ---\n" . $exportJson . "\n\n";

$redirectRepository = new InMemoryRedirectRepository();
$importer = new SeoMetadataImporter(new InMemorySeoOverrideRepository(), $redirectRepository);

// A dry run checks the rows and writes nothing.
$dryRun = $importer->importJson($exportJson, true);
echo "--- Dry run ---\n" . json_encode($dryRun, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n\n";

$import = $importer->importJson($exportJson);
echo "--- Import ---\n" . json_encode($import, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
echo 'The redirect now goes to product ' . $redirectRepository->findActiveByRequestedSlug('product', 1, 'old-product-page')?->targetEntityId . "\n\n";

// The records exist now, so the same file fails for each row, and tells you why.
$again = $importer->importJson($exportJson);
echo "--- Import again ---\n" . json_encode($again, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n";
