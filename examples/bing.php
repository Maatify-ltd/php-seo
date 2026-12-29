<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;

// One page: Copilot must not train with it, and must not use it or link to it in its answers.
echo (new FluentSeoBuilder())
    ->title('Market Report')
    ->crawlerRobots('bingbot', (new MetaRobotsBuilder())->aiTraining('disallow')->aiGrounding('disallowextended'))
    ->withoutSocialDefaults()
    ->render() . "\n\n";

// The whole site: no AI training. The answers of Copilot need the tag on each page.
echo (new RobotsTxtRenderer())->render(new RobotsTxtDTO(
    rules: [
        new RobotsRuleDTO(userAgent: '*', disallow: ['/admin/']),
        new RobotsRuleDTO(userAgent: RobotsRuleDTO::AI_TRAINING, disallow: ['/']),
    ],
));
