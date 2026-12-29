<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;

// A page such as a cart. Do not block it in robots.txt too, because a search engine must read the page to see the rule.
echo (new FluentSeoBuilder())
    ->title('Your Cart')
    ->noIndex()
    ->withoutSocialDefaults()
    ->render() . "\n\n";

// A file such as a PDF has no <head>. Send this header with it instead.
echo 'X-Robots-Tag: ' . (new MetaRobotsBuilder())->noIndex()->build() . "\n";
