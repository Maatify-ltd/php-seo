<?php

declare(strict_types=1);

/*
 * Loads the classes for the examples: from a clone of the package, or from the project that installed it.
 */

foreach ([__DIR__ . '/../vendor/autoload.php', __DIR__ . '/../../../autoload.php'] as $autoload) {
    if (is_file($autoload)) {
        require_once $autoload;

        return;
    }
}

fwrite(STDERR, "The Composer autoloader is missing. Run `composer install` first.\n");
exit(1);
