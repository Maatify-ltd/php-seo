<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;

/*
 * A value that no crawler can use, or that has a wrong type, throws the package exception.
 */

/**
 * Passes the values without the static types, as an untyped caller does.
 *
 * @param class-string $class
 */
function robotsTxtInputNew(string $class, mixed ...$arguments): object
{
    return (new ReflectionClass($class))->newInstance(...$arguments);
}

/** @var array<string, array{callable(): mixed, string}> $cases */
$cases = [
    'a disallow path without a slash' => [static fn() => new RobotsRuleDTO('*', disallow: ['/a', 'admin']), 'Field [disallow path 1] is invalid: [admin] must start with / or *, such as /admin/.'],
    'an allow path without a slash' => [static fn() => new RobotsRuleDTO('*', allow: ['admin']), 'Field [allow path 0] is invalid: [admin] must start with / or *, such as /admin/.'],
    'a full URL' => [static fn() => new RobotsRuleDTO('*', disallow: ['https://example.com/admin']), 'Field [disallow path 0] is invalid: [https://example.com/admin] must start with / or *, such as /admin/.'],
    'a number as a path' => [static fn() => robotsTxtInputNew(RobotsRuleDTO::class, userAgent: '*', allow: [5]), 'Field [allow path 0] is invalid: must be a string, int given.'],
    'null as a path' => [static fn() => robotsTxtInputNew(RobotsRuleDTO::class, userAgent: '*', disallow: [null]), 'Field [disallow path 0] is invalid: must be a string, null given.'],
    'a number as a comment' => [static fn() => robotsTxtInputNew(RobotsRuleDTO::class, userAgent: '*', comments: [5]), 'Field [comment 0] is invalid: must be a string, int given.'],
    'a number as a user agent' => [static fn() => robotsTxtInputNew(RobotsRuleDTO::class, userAgent: '*', additionalUserAgents: [5]), 'Field [additionalUserAgents 0] is invalid: must be a string, int given.'],
    'an array as a rule' => [static fn() => robotsTxtInputNew(RobotsTxtDTO::class, rules: [['userAgent' => '*']]), 'Field [rule 0] is invalid: must be a RobotsRuleDTO, array given.'],
    'a number as a sitemap' => [static fn() => robotsTxtInputNew(RobotsTxtDTO::class, sitemaps: [5]), 'Field [sitemap 0] is invalid: must be a string, int given.'],
    'a relative sitemap' => [static fn() => new RobotsTxtDTO(sitemaps: ['/sitemap.xml']), 'Field [sitemap 0]: URL [/sitemap.xml] is invalid: an absolute HTTP or HTTPS URL is needed, such as https://example.com/page.'],
    'a sitemap with a fragment' => [static fn() => new RobotsTxtDTO(sitemaps: ['https://example.com/a.xml', 'https://example.com/b.xml#x']), 'Field [sitemap 1]: URL [https://example.com/b.xml#x] is invalid: the address of a sitemap file has no part from # on.'],
];
foreach ($cases as $label => [$call, $expected]) {
    try {
        $call();
        $actual = 'nothing thrown';
    } catch (SeoInvalidArgumentException $exception) {
        $actual = $exception->getMessage();
    }
    if ($actual !== $expected) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected: {$expected}\nActual: {$actual}\n");
        exit(1);
    }
}

$rule = (new RobotsTxtRenderer())->renderRule(new RobotsRuleDTO('*', ['/', '/a*.pdf$'], ['', '*?sort=', '/ملفات/']));
if ($rule !== "User-agent: *\nAllow: /\nAllow: /a*.pdf$\nDisallow:\nDisallow: *?sort=\nDisallow: /ملفات/") {
    fwrite(STDERR, "Assertion failed: valid paths\n{$rule}\n");
    exit(1);
}

echo "Robots.txt input tests passed\n";
