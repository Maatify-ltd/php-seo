<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Common\Service\ReadableText;
use Maatify\Seo\Exception\SeoErrorCode;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\Builder\TwitterCardBuilder;
use Maatify\Seo\Social\ValueObject\SocialAudio;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Social\ValueObject\SocialVideo;
use Maatify\Seo\Validation\DTO\RobotsTxtValidationInputDTO;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
use Maatify\Seo\Validation\Service\Rfc9309RobotsValidator;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function mistakesAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

/**
 * @param array<string, mixed>|FluentSeoBuilder|SeoPagePresetOutputDTO $meta
 * @return list<string>
 */
function mistakesCodes(array|FluentSeoBuilder|SeoPagePresetOutputDTO $meta): array
{
    $codes = [];
    foreach (SeoMetaValidator::validate($meta)->issues as $issue) {
        $codes[] = "{$issue->severity} {$issue->code} {$issue->field}";
    }

    return $codes;
}

// 1. A sharing URL that no app can open is refused where it is set.
$page = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())->title('Blue shirt')->withoutSocialDefaults();
/** @var array<string, array{string, callable(string): mixed}> $setters */
$setters = [
    'openGraphImage' => ['openGraphImage', static fn(string $url): mixed => $page()->openGraphImage($url)],
    'openGraphUrl' => ['openGraphUrl', static fn(string $url): mixed => $page()->openGraphUrl($url)],
    'twitterImage' => ['twitterImage', static fn(string $url): mixed => $page()->twitterImage($url)],
    'OpenGraphBuilder url' => ['og:url', static fn(string $url): mixed => (new OpenGraphBuilder())->setUrl($url)],
    'OpenGraphBuilder image' => ['image', static fn(string $url): mixed => (new OpenGraphBuilder())->addImage($url)],
    'OpenGraphBuilder video' => ['video', static fn(string $url): mixed => (new OpenGraphBuilder())->addVideo($url)],
    'OpenGraphBuilder audio' => ['audio', static fn(string $url): mixed => (new OpenGraphBuilder())->addAudio($url)],
    'TwitterCardBuilder image' => ['image', static fn(string $url): mixed => (new TwitterCardBuilder())->setImage($url)],
    'TwitterCardBuilder player' => ['twitter:player', static fn(string $url): mixed => (new TwitterCardBuilder())->setPlayer($url)],
    'SocialImage secureUrl' => ['image secureUrl', static fn(string $url): mixed => new SocialImage('https://example.com/a.jpg', secureUrl: $url)],
    'SocialVideo secureUrl' => ['video secureUrl', static fn(string $url): mixed => new SocialVideo('https://example.com/a.mp4', $url)],
    'SocialAudio secureUrl' => ['audio secureUrl', static fn(string $url): mixed => new SocialAudio('https://example.com/a.mp3', $url)],
];
foreach ($setters as $label => [$field, $set]) {
    foreach (['/a.jpg', 'a.jpg', '//example.com/a.jpg', 'ftp://example.com/a.jpg', 'data:image/png;base64,AA==', 'https://example.com/a b.jpg'] as $url) {
        $error = null;
        try {
            $set($url);
        } catch (SeoInvalidArgumentException $exception) {
            $error = [str_starts_with($exception->getMessage(), "Field [{$field}]: URL [{$url}] is invalid"), $exception->getCode()];
        }
        mistakesAssertSame("{$label} refuses {$url}", [true, SeoErrorCode::INVALID_URL], $error);
    }
    foreach (['https://example.com/a.jpg', 'http://example.com/a.jpg?v=2', 'https://example.com/صورة.jpg', '', ' '] as $url) {
        $set($url);
    }
}
$meta = $page()->openGraphImage(" https://example.com/a.jpg\n")->openGraphUrl("\u{200B}https://example.com/a")->twitterImage(null)->buildMetaTags();
mistakesAssertSame('spaces around a URL are removed', ['https://example.com/a.jpg', 'https://example.com/a', null], [$meta->openGraphImage, $meta->openGraphUrl, $meta->twitterImage]);

// 2. The validator reports values that apps ignore.
$good = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())
    ->title('Blue cotton shirt')
    ->description(str_repeat('A clear description. ', 4))
    ->canonical('https://example.com/shirts/blue')
    ->openGraphImage('https://example.com/blue.jpg', 1200, 630);
$svg = ['warning og_image_svg og:image', 'warning twitter_image_svg twitter.image'];
mistakesAssertSame('good page', [], mistakesCodes($good()));
foreach (['https://example.com/a.svg', 'https://example.com/A.SVG?v=2#x', 'https://example.com/a.svgz'] as $url) {
    mistakesAssertSame($url, $svg, mistakesCodes($good()->openGraphImage($url)));
}
foreach (['https://example.com/a.svg.png', 'https://example.com/image?file=a.svg', 'https://example.com/svg'] as $url) {
    mistakesAssertSame($url, [], mistakesCodes($good()->openGraphImage($url)));
}
$small = ['warning og_image_too_small og:image'];
foreach ([[299, 200], [300, 199], [100, null], [null, 50]] as [$width, $height]) {
    mistakesAssertSame("size {$width}x{$height}", $small, mistakesCodes($good()->openGraphImage('https://example.com/a.jpg', $width, $height)));
}
foreach ([[300, 200], [300, null], [null, null]] as [$width, $height]) {
    mistakesAssertSame("size {$width}x{$height}", [], mistakesCodes($good()->openGraphImage('https://example.com/a.jpg', $width, $height)));
}
foreach (['summary', 'summary_large_image', 'app', 'player', ''] as $card) {
    mistakesAssertSame("card {$card}", [], array_values(array_diff(mistakesCodes($good()->twitterCard($card)), ['warning missing_twitter_card twitter.card'])));
}
mistakesAssertSame('card that is not UTF-8', true, is_string(json_encode(SeoMetaValidator::validate($good()->twitterCard("a\xFF")))));
mistakesAssertSame('size without an image', ['warning missing_og_image og:image'], mistakesCodes(['title' => 'Blue cotton shirt', 'description' => str_repeat('A clear description. ', 4), 'openGraphTitle' => 'T', 'openGraphDescription' => 'D', 'openGraphImageWidth' => 10]));
foreach (['ar_EG', 'fil_PH', ' en_US ', '', null] as $locale) {
    mistakesAssertSame('locale ' . var_export($locale, true), [], mistakesCodes($good()->locale($locale)));
}
$locale = ['warning invalid_og_locale og:locale'];
foreach (['ar-EG', 'ar', 'AR_EG', 'ar_eg', 'en_US.UTF-8'] as $value) {
    mistakesAssertSame("locale {$value}", $locale, mistakesCodes($good()->locale($value)));
}
mistakesAssertSame('locale of a builder', [...$locale, ...$locale], mistakesCodes(['title' => 'Blue cotton shirt', 'description' => str_repeat('A clear description. ', 4), 'openGraph' => (new OpenGraphBuilder())
    ->setTitle('T')->setDescription('D')->addImage('https://example.com/a.jpg')->setLocale('ar-EG')->setAlternateLocales(['en_US', 'fr-FR'])]));
mistakesAssertSame('locale in a list of tags', $locale, mistakesCodes(['title' => 'Blue cotton shirt', 'description' => str_repeat('A clear description. ', 4), 'openGraphTitle' => 'T', 'openGraphDescription' => 'D', 'openGraphImage' => 'https://example.com/a.jpg', 'openGraphTags' => [['property' => 'og:locale', 'content' => 'ar-EG']]]));
mistakesAssertSame('other locale of a preset', $locale, mistakesCodes(SeoPagePresetFactory::article('Blue cotton shirt', str_repeat('A clear description. ', 4), ['headline' => 'Blue cotton shirt', 'author' => 'Sara', 'datePublished' => '2026-01-31'], ['imageUrl' => 'https://example.com/a.jpg', 'locale' => 'ar_EG', 'alternateLocales' => ['en_US', 'fr-FR']])));
mistakesAssertSame('unknown card', ['warning invalid_twitter_card twitter.card'], mistakesCodes($good()->twitterCard('summary_big')));

$text = ['title' => 'Blue cotton shirt', 'description' => str_repeat('A clear description. ', 4)];
foreach ([
    'nested tags' => ['og:image' => 'https://example.com/a.svg', 'og:image:width' => '100'],
    'nested image' => ['image' => ['url' => 'https://example.com/a.svg', 'width' => 100]],
    'list of images' => ['image' => ['https://example.com/a.jpg', ['url' => 'https://example.com/a.svg', 'height' => 10]]],
] as $label => $image) {
    mistakesAssertSame($label, ['warning og_image_svg og:image', ...$small], mistakesCodes($text + ['openGraph' => $text + $image]));
}
mistakesAssertSame('nested Twitter image', ['warning twitter_image_svg twitter.image'], mistakesCodes($text + ['twitter' => $text + ['card' => 'summary', 'image' => ['url' => 'https://example.com/a.svg']]]));
mistakesAssertSame('nested Twitter values', ['warning twitter_image_svg twitter.image', 'warning invalid_twitter_card twitter.card'], mistakesCodes($text + ['twitter' => $text + ['card' => 'big', 'image' => 'https://example.com/a.svg']]));

// 3. A crawler with its own group does not follow the rules of `*`.
/** @return list<array{string, int|null, string}> */
$notes = static fn(string $robots): array => array_values(array_map(
    static fn(SeoCompanionDiagnosticDTO $item): array => [$item->severity, $item->target->line, preg_match('/group: (.*?)\. Check/', $item->message, $match) === 1 ? $match[1] : ''],
    array_filter(
        (new Rfc9309RobotsValidator())->validate(new RobotsTxtValidationInputDTO($robots))->diagnostics,
        static fn(SeoCompanionDiagnosticDTO $item): bool => $item->code === 'robots_rfc9309_group_without_wildcard_rules',
    ),
));
$rendered = static fn(RobotsRuleDTO ...$rules): string => (new RobotsTxtRenderer())->render(new RobotsTxtDTO(rules: array_values($rules)));
$all = new RobotsRuleDTO('*', disallow: ['/admin/']);
mistakesAssertSame('forgotten path', [['info', 4, '/admin/']], $notes($rendered($all, new RobotsRuleDTO('GPTBot', disallow: ['/blog/']))));
mistakesAssertSame('group that allows all', [['info', 4, '/admin/']], $notes($rendered($all, new RobotsRuleDTO('GPTBot', allow: ['/']))));
mistakesAssertSame('group without rules', [['info', 3, '/admin/']], $notes("User-agent: *\nDisallow: /admin/\nUser-agent: GPTBot"));
mistakesAssertSame('named group first, with other lines between', [['info', 1, '/admin/']], $notes("user-agent: GPTBot\nCrawl-delay: 5\nDisallow: /blog/\nSitemap: https://example.com/s.xml\nUSER-AGENT: *\nDisallow: /admin/"));
mistakesAssertSame('shared group', [['info', 3, '/admin/'], ['info', 4, '/admin/']], $notes("User-agent: *\nDisallow: /admin/\nUser-agent: a\nUser-agent: b\nDisallow: /blog/"));
mistakesAssertSame('long list', [['info', 6, '/a, /b, /c, and 1 more']], $notes("User-agent: *\nDisallow: /a\nDisallow: /b\nDisallow: /c\nDisallow: /d\nUser-agent: x\nDisallow: /z"));
foreach ([
    'repeated path' => "User-agent: *\nDisallow: /admin/\nUser-agent: GPTBot\nDisallow: /admin/\nDisallow: /blog/",
    'closed site' => "User-agent: *\nDisallow: /admin/\nUser-agent: GPTBot\nDisallow: /",
    'closed site with a wildcard' => "User-agent: *\nDisallow: /admin/\nUser-agent: GPTBot\nDisallow: *",
    'shorter path' => "User-agent: *\nDisallow: /admin/\nUser-agent: GPTBot\nDisallow: /adm*",
    'path allowed on purpose' => "User-agent: *\nDisallow: /admin/\nUser-agent: GPTBot\nAllow: /admin/",
    'site open only for some crawlers' => "User-agent: *\nDisallow: /\nUser-agent: Googlebot\nAllow: /",
    'two groups of one crawler' => "User-agent: *\nDisallow: /admin/\nUser-agent: GPTBot\nDisallow: /blog/\nUser-agent: gptbot\nDisallow: /admin/",
    'crawler that shares the * group' => "User-agent: *\nUser-agent: GPTBot\nDisallow: /admin/",
    'wildcard that covers the path' => "User-agent: *\nDisallow: /admin/\nUser-agent: G\nDisallow: /*admin",
    'leading wildcard' => "User-agent: *\nDisallow: /*.pdf$\nUser-agent: G\nDisallow: *.pdf$",
    'letter case of an encoded path' => "User-agent: *\nDisallow: /caf%c3%a9\nUser-agent: G\nDisallow: /caf%C3%A9",
    'encoded and plain path' => "User-agent: *\nDisallow: /café/%61\nUser-agent: G\nDisallow: /caf%C3%A9/a",
    'path open again with a wildcard' => "User-agent: *\nDisallow: /admin/\nAllow: /admin/*\nUser-agent: G\nDisallow: /b",
    'path allowed on purpose with a wildcard' => "User-agent: *\nDisallow: /admin/\nUser-agent: G\nAllow: /admin/*",
    'path that is not valid' => "User-agent: *\nDisallow: admin\nUser-agent: G\nDisallow: /b",
    'crawler name that is not valid' => "User-agent: *\nDisallow: /admin/\nUser-agent: GPTBot/1.0\nDisallow: /b",
    'end of the path' => "User-agent: *\nDisallow: /*/a$\nUser-agent: G\nDisallow: /*a$",
    'exact path that an Allow also names' => "User-agent: *\nDisallow: /admin/*\nUser-agent: G\nDisallow: /admin/*\nAllow: /admin/",
    'no * group' => "User-agent: GPTBot\nDisallow: /blog/",
    '* blocks nothing' => "User-agent: *\nDisallow:\nUser-agent: GPTBot\nDisallow: /blog/",
    'path open again for *' => "User-agent: *\nDisallow: /admin/\nAllow: /admin/\nUser-agent: GPTBot\nDisallow: /blog/",
] as $label => $robots) {
    mistakesAssertSame($label, [], $notes($robots));
}
mistakesAssertSame('path that is not UTF-8', [['info', 3, '/caf%E9/']], $notes("User-agent: *\nDisallow: /caf\xE9/\nUser-agent: GPTBot"));
foreach ([
    'Allow wins against Disallow of the same length' => "Disallow: /\nAllow: /",
    'longer Allow' => "Disallow: /\nAllow: /admin",
    'only the exact address' => 'Disallow: /admin/$',
    'only a part of the folder' => 'Disallow: /admin/users/',
    'other end' => 'Disallow: /*.pdf$',
    'one page of the folder' => 'Disallow: /admin/x',
] as $label => $rules) {
    mistakesAssertSame($label, [['info', 3, '/admin/']], $notes("User-agent: *\nDisallow: /admin/\nUser-agent: G\n{$rules}"));
}
mistakesAssertSame('parts of a wildcard do not overlap', [['info', 3, '/a$']], $notes("User-agent: *\nDisallow: /a$\nUser-agent: G\nDisallow: /a*a$"));
mistakesAssertSame('shorter Allow of *', [['info', 4, '/admin/']], $notes("User-agent: *\nDisallow: /admin/\nAllow: /admin\nUser-agent: G\nDisallow: /b"));
mistakesAssertSame('Allow of * for one page', [['info', 4, '/admin/']], $notes("User-agent: *\nDisallow: /admin/\nAllow: /admin/x\nUser-agent: G\nDisallow: /b"));
mistakesAssertSame('long path is cut', [['info', 3, '/' . str_repeat('é', 99) . '…']], $notes("User-agent: *\nDisallow: /" . str_repeat('é', 500) . "\nUser-agent: G"));
foreach ([[3, 'é…'], [4, 'éé…'], [5, 'ééa']] as [$length, $expected]) {
    mistakesAssertSame("text cut to {$length} bytes", $expected, ReadableText::from('ééa', $length));
}
mistakesAssertSame('long path that is not UTF-8', [['info', 3, '/' . str_repeat('%E9', 199) . '…']], $notes("User-agent: *\nDisallow: /" . str_repeat("\xE9", 500) . "\nUser-agent: G"));
$many = "User-agent: *\nDisallow: /admin/\n";
for ($i = 0; $i < 1001; $i++) {
    $many .= 'User-agent: ' . strtr((string) $i, '0123456789', 'abcdefghij') . "\nDisallow: /blog/\n";
}
$diagnostics = (new Rfc9309RobotsValidator())->validate(new RobotsTxtValidationInputDTO($many))->diagnostics;
$last = end($diagnostics);
mistakesAssertSame('list of groups is limited', [1001, 'robots_rfc9309_diagnostics_limit_reached'], [count($diagnostics), $last === false ? '' : $last->code]);

// A large file is compared only in part, and never stops the process.
$name = static fn(int $number): string => strtr((string) $number, '0123456789', 'abcdefghij');
$agents = implode('', array_map(static fn(int $number): string => 'User-agent: ' . $name($number) . "\n", range(1, 3000)));
$paths = implode('', array_map(static fn(int $number): string => "Disallow: /folder/{$number}/\n", range(1, 3000)));
$groups = implode('', array_map(static fn(int $number): string => 'User-agent: ' . $name($number) . "\nDisallow: /z{$number}\n", range(1, 3000)));
// The time of this process only, so that other programs on a busy computer do not count.
$processTime = static function (): float {
    $usage = getrusage();
    $seconds = $usage === false ? null : $usage['ru_utime.tv_sec'] ?? null;
    $microseconds = $usage === false ? null : $usage['ru_utime.tv_usec'] ?? null;
    mistakesAssertSame('the time of the process is known', true, is_int($seconds) && is_int($microseconds));

    return is_int($seconds) && is_int($microseconds) ? $seconds + $microseconds / 1_000_000 : 0.0;
};
$sameLetters = str_replace('folder/', 'pppppppp', $paths);
$shortRules = implode('', array_map(static fn(int $number): string => "Disallow: /z{$number}\n", range(1, 3000)));
$large = [
    'shared group' => ["{$agents}User-agent: *\n{$paths}", 0],
    'many groups' => ["User-agent: *\n{$paths}{$groups}", null],
    'path that is too long' => ["User-agent: *\nDisallow: /" . str_repeat('a', 500_000) . "\nUser-agent: x\nDisallow: /z", 0],
    'long paths for many crawlers' => ["User-agent: *\n" . implode('', array_map(static fn(string $letter): string => 'Disallow: /' . str_repeat($letter, 1_990) . "\n", ['a', 'b', 'c'])) . $agents, 1001],
    'many Allow rules of *' => ["User-agent: *\n{$paths}" . str_replace(['Disallow', '/folder'], ['Allow', '/another-folder'], $paths) . "User-agent: x\nDisallow: /z", null],
    'many longer Allow rules' => ["User-agent: *\n{$paths}User-agent: x\n" . str_replace(['Disallow', '/folder'], ['Allow', '/another-folder'], $paths), null],
    'one large group shared in different ways' => ["User-agent: *\nDisallow: /q\n" . $agents . str_replace('folder', str_repeat('f', 100), $paths) . $groups, null],
    'long rules shared in different ways' => ["User-agent: *\nDisallow: /q\n{$agents}Disallow: /q\n" . implode('', array_map(static fn(int $number): string => 'Disallow: /' . str_repeat('f', 1_900) . "{$number}\n", range(1, 100))) . $groups, null],
    'many rules that are too short to win' => ["User-agent: *\n{$sameLetters}User-agent: x\nDisallow: /*p*p*p*p*p*p*p\n{$shortRules}", null],
    'many Allow rules of * that are too short to win' => ["User-agent: *\n{$sameLetters}Allow: /" . str_repeat('q', 30) . "\n" . str_replace('Disallow', 'Allow', $shortRules) . "User-agent: x\nDisallow: /k", null],
    'long wildcards' => ["User-agent: *\nDisallow: /" . str_repeat('a', 1_900) . "b\nUser-agent: x\n" . implode('', array_map(static fn(int $number): string => 'Disallow: /' . str_repeat('*a', 900) . "c{$number}\n", range(1, 250))), 1],
];
foreach ($large as $label => [$robots, $expected]) {
    memory_reset_peak_usage();
    $memory = memory_get_usage();
    $start = $processTime();
    $diagnostics = (new Rfc9309RobotsValidator())->validate(new RobotsTxtValidationInputDTO($robots))->diagnostics;
    mistakesAssertSame("{$label} is fast", true, $processTime() - $start < 30.0);
    mistakesAssertSame("{$label} uses little memory", true, memory_get_peak_usage() - $memory < 60_000_000);
    mistakesAssertSame("{$label} findings", $expected ?? count($diagnostics), count($diagnostics));
    if ($expected === null) {
        mistakesAssertSame("{$label} says that it is not complete", 'robots_rfc9309_diagnostics_limit_reached', end($diagnostics)->code ?? '');
    }
}

echo "Sharing and crawler mistakes tests passed\n";
