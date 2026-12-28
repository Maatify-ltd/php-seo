<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;

$robotsTxt = new RobotsTxtDTO(
    rules: [
        new RobotsRuleDTO(userAgent: '*', disallow: ['/admin/']),
        // Seznam opens at most one page every 30 seconds. Its group repeats the paths of the first one.
        new RobotsRuleDTO(userAgent: 'SeznamBot', disallow: ['/admin/'], requestRate: '1/30s'),
        // Keeps the site out of the AI answers of Yandex and Seznam, but not out of their normal results.
        new RobotsRuleDTO(userAgent: 'YandexAdditional', disallow: ['/'], additionalUserAgents: ['YandexAdditionalBot', 'Seznam-Extended']),
    ],
    sitemaps: ['https://example.com/sitemap.xml'],
    // Yandex reads /shop/shirts?ref=mail and /shop/shirts as one page.
    cleanParams: ['ref&sort /shop/'],
);

echo (new RobotsTxtRenderer())->render($robotsTxt), "\n";

// Keeps one page out of Yandex only. robots() must not say index or follow here.
echo (new FluentSeoBuilder())
    ->title('Offers for other countries')
    ->robots('max-image-preview:large')
    ->crawlerRobots('yandex', 'noindex')
    ->withoutSocialDefaults()
    ->render(), "\n";
