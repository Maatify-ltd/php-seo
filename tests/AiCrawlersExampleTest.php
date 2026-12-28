<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\Service\GoogleRobotsTxtValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;

function aiCrawlersAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAILED {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

$expected = <<<'ROBOTS'
User-agent: *
Disallow: /admin/

User-agent: GPTBot
User-agent: ClaudeBot
User-agent: Google-Extended
User-agent: Applebot-Extended
Disallow: /

ROBOTS;

ob_start();
require __DIR__ . '/../examples/ai-crawlers.php';
aiCrawlersAssertSame('example output', $expected, ob_get_clean());

$guide = (string) file_get_contents(__DIR__ . '/../docs/guides/usage/ai-crawlers.md');
aiCrawlersAssertSame('the guide shows the output', true, str_contains($guide, "```text\n{$expected}```"));

$input = new RobotsTxtValidationInputDTO($expected);
aiCrawlersAssertSame('RFC 9309', [], (new Rfc9309RobotsValidator())->validate($input)->diagnostics);
aiCrawlersAssertSame('Google', [], (new GoogleRobotsTxtValidator())->validate($input)->diagnostics);

$html = (new FluentSeoBuilder())->title('A report')->crawlerRobots('applebot', 'nosnippet')->render();
aiCrawlersAssertSame('the tag for Apple', true, str_contains($html, '<meta name="applebot" content="nosnippet">'));

echo "AI crawlers example tests passed\n";
