<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Metadata\DTO\MetaTagsDTO;
use Maatify\Seo\Metadata\Mapper\MetaTagsHtmlRenderer;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Robots\Builder\MetaRobotsBuilder;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;
use Maatify\Seo\Validation\DTO\RobotsMetaValidationInputDTO;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\Service\GoogleRobotsMetaValidator;
use Maatify\Seo\Validation\Service\GoogleRobotsTxtValidator;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function bingAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function bingAssertThrows(string $label, string $message, callable $call): void
{
    try {
        $call();
    } catch (SeoInvalidArgumentException $exception) {
        bingAssertSame($label, true, str_contains($exception->getMessage(), $message));

        return;
    }
    bingAssertSame($label, 'an exception', 'no exception');
}

/**
 * @param array<string, mixed>|object $meta
 * @return list<string> the code and field of each robots issue
 */
function bingRobotsIssues(array|object $meta): array
{
    $codes = [];
    foreach (SeoMetaValidator::validate($meta)->issues as $issue) {
        if (str_starts_with($issue->code, 'robots_')) {
            $codes[] = $issue->code . ' ' . $issue->field;
        }
    }

    return $codes;
}

// The two rules are independent, and a second value replaces the first, however it was given.
foreach (['allow', 'disallow'] as $value) {
    bingAssertSame("training {$value}", "ai-training:{$value}", (new MetaRobotsBuilder())->aiTraining($value)->build());
}
foreach (['allow', 'disallowextended', 'disallow'] as $value) {
    bingAssertSame("grounding {$value}", "ai-grounding:{$value}", (new MetaRobotsBuilder())->aiGrounding($value)->build());
}
bingAssertSame(
    'the last value counts',
    '<meta name="bingbot" content="noindex, ai-training:disallow, ai-grounding:disallowextended">',
    (new MetaRobotsBuilder())->noIndex()->aiTraining('allow')->add('AI-Grounding:Disallow')->add('AI-Training:Disallow')->aiGrounding('disallowextended')->toHtml('bingbot'),
);
bingAssertSame('a repeated training value', 'ai-training:disallow', (new MetaRobotsBuilder())->aiTraining('allow')->aiTraining('disallow')->build());
bingAssertSame('spaces around a colon', 'ai-grounding:disallow, max-snippet:5', (new MetaRobotsBuilder())->aiGrounding('allow')->add('AI-Grounding : Disallow')->maxSnippet(9)->add('max-snippet : 5')->build());
bingAssertSame('a date with spaces before the colon', 'unavailable_after: Sat, 1 Dec 2029', (new MetaRobotsBuilder())->unavailableAfter('2029-01-01')->add('Unavailable_After : Sat, 1 Dec 2029')->build());
bingAssertSame('a date with a comma is one rule', ['unavailable_after: Sat, 1 Dec 2029'], (new MetaRobotsBuilder())->add('Unavailable_After : Sat, 1 Dec 2029')->toArray());
bingAssertSame('a date after another rule', ['noindex', 'unavailable_after: Sat, 1 Dec 2029'], (new MetaRobotsBuilder())->add('noindex, unavailable_after: Sat, 1 Dec 2029')->toArray());
bingAssertSame('another rule stays as given', 'My-Rule : X', (new MetaRobotsBuilder())->add('My-Rule : X')->build());
bingAssertThrows('a wrong training value', 'allow, disallow', static fn() => (new MetaRobotsBuilder())->aiTraining('disallowextended'));
bingAssertThrows('a wrong grounding value', 'disallowextended', static fn() => (new MetaRobotsBuilder())->aiGrounding('dissallow'));

// The tag of one crawler follows the general tag and does not change it.
$page = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())->title('Report')->withoutSocialDefaults();
bingAssertSame(
    'the tags of two crawlers',
    "<title>Report</title>\n<meta name=\"robots\" content=\"index,follow\">\n<meta name=\"BingBot\" content=\"ai-grounding:disallow\">\n<meta name=\"googlebot\" content=\"a&quot;b\">",
    $page()->crawlerRobots('bingbot', 'nosnippet')->crawlerRobots('googlebot', 'a"b')->crawlerRobots('BingBot', (new MetaRobotsBuilder())->aiGrounding('disallow'))->render(),
);
bingAssertSame('no empty tag', "<title>Report</title>\n<meta name=\"robots\" content=\"index,follow\">", $page()->render());
foreach (['', ' ', "\u{A0}"] as $blank) {
    bingAssertThrows('blank rules', 'crawlerRobots', static fn() => $page()->crawlerRobots('bingbot', $blank));
}
bingAssertThrows('a builder without rules', 'crawlerRobots', static fn() => $page()->crawlerRobots('bingbot', new MetaRobotsBuilder()));
foreach (['', 'robots', 'Robots', 'bing bot', 'bingbot">', "bingbot\n"] as $name) {
    bingAssertThrows("the name {$name}", 'crawler', static fn() => $page()->crawlerRobots($name, 'nosnippet'));
}

bingAssertSame('a name with other characters', 1, substr_count($page()->crawlerRobots('My_bot-2', 'nosnippet')->render(), '<meta name="My_bot-2" content="nosnippet">'));
bingAssertSame(
    'the values of a DTO',
    "<title>Report</title>\n<meta name=\"robots\" content=\"index,follow\">\n<meta name=\"a&quot;&gt;&lt;b\" content=\"x\">",
    (new MetaTagsHtmlRenderer())->render(new MetaTagsDTO('Report', null, null, crawlerRobots: [['name' => 'a"><b', 'content' => 'x'], ['name' => 'bingbot', 'content' => ' ']])),
);

// A preset takes the same values as its robots option.
foreach (['ai-training:disallow, nosnippet', ['ai-training:disallow', 'nosnippet'], (new MetaRobotsBuilder())->aiTraining('disallow')->noSnippet()] as $rules) {
    $preset = SeoPagePresetFactory::generic('Report', null, ['crawlerRobots' => ['bingbot' => $rules]]);
    bingAssertSame('the preset tag', 1, substr_count($preset->html, '<meta name="bingbot" content="ai-training:disallow, nosnippet">'));
    bingAssertSame('the preset data', [['name' => 'bingbot', 'content' => 'ai-training:disallow, nosnippet']], $preset->metaTags->jsonSerialize()['crawler_robots']);
    bingAssertSame('the general rules stay', 'index, follow', $preset->robots);
}
foreach ([
    'a text' => ['ai-training:disallow', 'Expected an array'],
    'a list' => [['ai-training:disallow'], 'name of a crawler'],
    'a wrong type' => [['bingbot' => 5], 'crawlerRobots.bingbot'],
    'a blank value' => [['bingbot' => ' '], 'crawlerRobots.bingbot'],
    'a blank rule in a list' => [['bingbot' => ['']], 'crawlerRobots.bingbot'],
    'an empty list' => [['bingbot' => []], 'crawlerRobots'],
    'the general name' => [['robots' => 'noindex'], 'crawler'],
] as $label => [$value, $message]) {
    bingAssertThrows($label, $message, static fn() => SeoPagePresetFactory::generic('Report', null, ['crawlerRobots' => $value]));
}

// The training rule of a whole site is a valid robots.txt group.
$robotsTxt = (new RobotsTxtRenderer())->render(new RobotsTxtDTO([
    new RobotsRuleDTO('*', disallow: ['/admin/']),
    new RobotsRuleDTO(RobotsRuleDTO::AI_TRAINING, disallow: ['/']),
]));
bingAssertSame('robots.txt', "User-agent: *\nDisallow: /admin/\n\nUser-agent: __usage_ai-training\nDisallow: /\n", $robotsTxt);
$input = new RobotsTxtValidationInputDTO($robotsTxt);
bingAssertSame('robots.txt for Google', [], (new GoogleRobotsTxtValidator())->validate($input)->diagnostics);
bingAssertSame('robots.txt for the RFC', [], (new Rfc9309RobotsValidator())->validate($input)->diagnostics);

// The validators know the rules, and find a wrong value.
$codes = static fn(string ...$rules): array => array_map(static fn($diagnostic): string => $diagnostic->code, (new GoogleRobotsMetaValidator())->validate(new RobotsMetaValidationInputDTO(array_values($rules)))->diagnostics);
foreach (['ai-training:allow', 'ai-training:disallow', 'ai-grounding:allow', 'AI-Grounding: DisallowExtended', 'ai-grounding:disallow'] as $rule) {
    bingAssertSame("Google and {$rule}", ['robots_meta_rule_unused_by_google'], $codes($rule));
}
foreach (['ai-training', 'ai-training:disallowextended', 'ai-grounding:dissallow'] as $rule) {
    bingAssertSame("Google and {$rule}", ['robots_meta_unknown_rule'], $codes($rule));
}
foreach (['ai-training:disallow', 'ai-grounding:disallow'] as $rule) {
    bingAssertSame("a date and {$rule}", true, in_array('robots_meta_rule_inside_unavailable_after', $codes('unavailable_after: 2030-01-01, ' . $rule), true));
}
$issues = static fn(string $robots): array => bingRobotsIssues(['title' => 'Report', 'robots' => $robots]);
bingAssertSame('the page check accepts the rules', [], $issues('index, ai-training:disallow, AI-Grounding : DisallowExtended'));
bingAssertSame('the page check finds a wrong value', ['robots_unknown_directive robots'], $issues('index, ai-training:dissallow'));

// The page check reads the tag of each crawler alone, in every page object.
$typo = $page()->crawlerRobots('bingbot', 'ai-grounding:dissallow')->crawlerRobots('googlebot', 'noindex, index');
$expected = ['robots_unknown_directive crawlerRobots.bingbot', 'robots_index_conflict crawlerRobots.googlebot'];
bingAssertSame('a builder', $expected, bingRobotsIssues($typo));
bingAssertSame('a DTO', $expected, bingRobotsIssues($typo->buildMetaTags()));
bingAssertSame('the JSON of a DTO', $expected, bingRobotsIssues($typo->buildMetaTags()->jsonSerialize()));
bingAssertSame('a preset', $expected, bingRobotsIssues(SeoPagePresetFactory::generic('Report', null, ['crawlerRobots' => ['bingbot' => 'ai-grounding:dissallow', 'googlebot' => 'noindex, index']])));
bingAssertSame('other rules for one crawler', [], bingRobotsIssues($page()->crawlerRobots('googlebot', 'noindex, nofollow')->crawlerRobots('bingbot', 'ai-training:disallow')));
bingAssertSame('the follow rules of one crawler', ['robots_follow_conflict crawlerRobots.googlebot'], bingRobotsIssues($page()->crawlerRobots('googlebot', 'follow, nofollow')));
foreach (['noidex', ['noidex'], (new MetaRobotsBuilder())->add('noidex')] as $rules) {
    bingAssertSame('the general rules', ['robots_unknown_directive robots'], bingRobotsIssues(['title' => 'Report', 'robots' => $rules]));
    bingAssertSame('the form of the preset option', ['robots_unknown_directive crawlerRobots.bingbot'], bingRobotsIssues(['title' => 'Report', 'crawlerRobots' => ['bingbot' => $rules]]));
}
$messages = array_column(array_map(static fn($issue): array => $issue->jsonSerialize(), SeoMetaValidator::validate($typo)->issues), 'message');
bingAssertSame('the message names the crawler', true, in_array('The package does not know the directive [ai-grounding:dissallow] in the bingbot tag. Check its spelling.', $messages, true));
set_error_handler(static function (int $level, string $message): never {
    throw new ErrorException($message, 0, $level);
});
foreach (['text', ['text'], [['name' => 5]], [['content' => 'noidex']], [['name' => 'bingbot']]] as $other) {
    bingAssertSame('other data', [], bingRobotsIssues(['title' => 'Report', 'crawlerRobots' => $other]));
}

echo "Bing AI preference tests passed\n";
