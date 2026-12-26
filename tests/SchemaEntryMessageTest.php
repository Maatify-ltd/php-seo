<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\JsonLdBuilderTrait;
use Maatify\Seo\JsonLd\Builder\ProductJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\DTO\SeoPagePayloadDTO;

/** @return array{int|string, string}|null */
function schemaEntryError(callable $callback): ?array
{
    try {
        $callback();
    } catch (SeoInvalidArgumentException $exception) {
        return [$exception->getCode(), $exception->getMessage()];
    }

    return null;
}

function schemaEntryAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$payload = static fn(array $schemas): SeoPagePayloadDTO => new SeoPagePayloadDTO(new MetaTagsDTO('Mug', null, null, 'index,follow'), $schemas);
$command = static fn(array $schemas): RenderSeoPageCommand => new RenderSeoPageCommand('product', '1', 1, 'Mug', null, schemas: $schemas);
$interfaceOnly = new class implements JsonLdBuilderInterface {
    use JsonLdBuilderTrait;
};
$dto = new JsonLdSchemaDTO(['@type' => 'Product']);
$payloadError = [SeoErrorCode::INVALID_EMPTY_FIELD, 'Field [schemas[1]] must be a JsonLdSchemaDTO.'];
$commandError = [SeoErrorCode::INVALID_EMPTY_FIELD, 'Field [schemas[1]] must be a JsonSerializable schema, such as a JsonLdSchemaDTO or a builder that extends AbstractJsonLdBuilder.'];

schemaEntryAssertSame('payload, interface only', $payloadError, schemaEntryError(static fn() => $payload([$dto, $interfaceOnly])));
schemaEntryAssertSame('payload, builder', $payloadError, schemaEntryError(static fn() => $payload([$dto, new ProductJsonLdBuilder()])));
schemaEntryAssertSame('payload, DTO', null, schemaEntryError(static fn() => $payload([$dto])));
schemaEntryAssertSame('command, interface only', $commandError, schemaEntryError(static fn() => $command([$dto, $interfaceOnly])));
schemaEntryAssertSame('command, array', $commandError, schemaEntryError(static fn() => $command([$dto, ['@type' => 'Product']])));
schemaEntryAssertSame('command, builder', null, schemaEntryError(static fn() => $command([$dto, new ProductJsonLdBuilder()])));

echo "Schema entry message tests passed\n";
