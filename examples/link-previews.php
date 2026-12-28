<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;

// One image for every app: 1200 x 630 pixels, and smaller than 600 KB for WhatsApp.
echo (new FluentSeoBuilder())
    ->title('Blue Shirt')
    ->description('A cotton shirt in four sizes.')
    ->canonical('https://example.com/shirts/blue')
    ->siteName('Example Store')
    ->openGraphImage('https://example.com/shirts/blue.jpg', width: 1200, height: 630)
    ->openGraphImageAlt('A folded blue shirt')
    ->render() . "\n";
