<?php

declare(strict_types=1);

/* The package works without maatify/php-persistence, and only the admin lists refuse to start. So this test has its own autoloader. */

use Maatify\Seo\Exception\SeoConfigurationException;
use Maatify\Seo\Factory\SeoBindings;
use Maatify\Seo\Redirect\Management\Repository\Pdo\PdoAdminRedirectListRepository;
use Maatify\Seo\SeoOverride\Management\Repository\Pdo\PdoAdminSeoOverrideListRepository;

spl_autoload_register(static function (string $class): void {
    $root = dirname(__DIR__);
    foreach (['Maatify\\Seo\\' => $root . '/src/', 'Maatify\\Exceptions\\' => $root . '/vendor/maatify/exceptions/src/'] as $prefix => $directory) {
        $file = $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (str_starts_with($class, $prefix) && is_file($file)) {
            require $file;
        }
    }
});

function optionalPersistenceAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}. Expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . ".\n");
        exit(1);
    }
}

$pdo = new PDO('sqlite::memory:');
$services = [PDO::class => $pdo];
foreach (SeoBindings::all() as $id => $factory) {
    $services[$id] = $factory($services);
}
optionalPersistenceAssertSame('every service of all() starts', count(SeoBindings::all()) + 1, count($services));

foreach ([PdoAdminRedirectListRepository::class, PdoAdminSeoOverrideListRepository::class] as $class) {
    optionalPersistenceAssertSame('adminLists() has ' . $class, true, isset(SeoBindings::adminLists()[$class]));
    try {
        new $class($pdo);
        $message = 'nothing was thrown';
    } catch (SeoConfigurationException $exception) {
        $message = $exception->getMessage();
    }
    optionalPersistenceAssertSame($class, 'This capability needs the package [maatify/php-persistence] ^1.1. Install it with Composer, or use your own repository.', $message);
}

echo "Optional persistence package tests passed\n";
