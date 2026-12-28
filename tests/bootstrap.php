<?php

declare(strict_types=1);

$autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';

if (! is_file($autoloadPath)) {
    throw new RuntimeException(sprintf(
        'Composer autoloader is missing at [%s]. Run composer install before executing standalone tests.',
        $autoloadPath,
    ));
}

require_once $autoloadPath;

function testRuntimeIsString(mixed $value): bool
{
    return is_string($value);
}

/**
 * Adds the Schema.org context to each schema without one, for tests of another rule of the validator.
 */
function schemaWithContext(mixed $jsonLd): mixed
{
    if (!is_array($jsonLd) || $jsonLd === []) {
        return $jsonLd;
    }

    return array_is_list($jsonLd)
        ? array_map(static fn(mixed $schema): mixed => is_array($schema) && !array_is_list($schema) ? schemaWithContext($schema) : $schema, $jsonLd)
        : $jsonLd + ['@context' => 'https://schema.org'];
}
