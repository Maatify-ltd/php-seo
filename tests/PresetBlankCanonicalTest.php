<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Page\Factory\EcommerceSeoPresetFactory;
use Maatify\Seo\Page\Factory\LocalBusinessSeoPresetFactory;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

/*
 * A blank canonical URL leaves `url` out of every schema of a preset.
 */

function presetBlankCanonicalAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

/**
 * @param array<string, mixed> $options
 * @return array<string, list<JsonLdSchemaDTO>>
 */
function presetBlankCanonicalSchemas(array $options): array
{
    $shop = ['name' => 'Shop', 'telephone' => '+201000000000'];
    return [
        'generic' => SeoPagePresetFactory::generic('Mug', null, $options)->schemas,
        'offerLanding' => EcommerceSeoPresetFactory::offerLanding('Mug', null, ['price' => 5], $options)->schemas,
        'businessHome' => LocalBusinessSeoPresetFactory::businessHome('Shop', null, $shop, $options)->schemas,
        'locationPage' => LocalBusinessSeoPresetFactory::locationPage('Shop', null, $shop, $options)->schemas,
        'servicePage' => LocalBusinessSeoPresetFactory::servicePage('Repair', null, ['name' => 'Repair'], $shop, $options)->schemas,
        'contactPage' => LocalBusinessSeoPresetFactory::contactPage('Contact', null, $shop, [], $options)->schemas,
    ];
}

$withoutUrl = presetBlankCanonicalSchemas([]);
foreach ([['canonicalUrl' => ' '], ['canonicalUrl' => "\n"], ['canonicalBaseUrl' => ' ']] as $options) {
    foreach (presetBlankCanonicalSchemas($options) as $name => $schemas) {
        presetBlankCanonicalAssertSame($name . ' with ' . json_encode($options), json_encode($withoutUrl[$name]), json_encode($schemas));
    }
}

foreach (presetBlankCanonicalSchemas(['canonicalUrl' => 'https://example.com/mug']) as $name => $schemas) {
    foreach (array_filter($schemas, static fn(JsonLdSchemaDTO $schema): bool => ($schema->jsonSerialize()['@type'] ?? null) !== 'Service') as $schema) {
        presetBlankCanonicalAssertSame($name . ' keeps a URL', 'https://example.com/mug', $schema->jsonSerialize()['url'] ?? null);
    }
}

// A blank URL does not count as the contact detail that a business needs.
$message = null;
try {
    LocalBusinessSeoPresetFactory::locationPage('Shop', null, ['name' => 'Shop'], ['canonicalUrl' => ' ']);
} catch (SeoInvalidArgumentException $exception) {
    $message = $exception->getMessage();
    presetBlankCanonicalAssertSame('the error code stays', SeoErrorCode::INVALID_EMPTY_FIELD, $exception->getCode());
}
presetBlankCanonicalAssertSame('a business with a blank URL only', 'Field [business.address, business.telephone, business.email, or the canonicalUrl option] must not be empty.', $message);

echo "Preset blank canonical tests passed\n";
