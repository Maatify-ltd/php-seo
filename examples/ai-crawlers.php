<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;

// Keeps the site out of AI training. The search crawlers, such as OAI-SearchBot, follow the first group and stay allowed.
// Google-Extended also keeps the site out of the answers of Gemini. If you remove it, Google may also train AI with your pages.
$robotsTxt = new RobotsTxtDTO(
    rules: [
        new RobotsRuleDTO(userAgent: '*', disallow: ['/admin/']),
        new RobotsRuleDTO(
            userAgent: 'GPTBot',
            disallow: ['/'],
            additionalUserAgents: ['ClaudeBot', 'Google-Extended', 'Applebot-Extended'],
        ),
    ],
);

echo (new RobotsTxtRenderer())->render($robotsTxt);
