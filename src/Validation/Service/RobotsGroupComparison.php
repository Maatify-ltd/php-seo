<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Common\Service\ReadableText;
use Maatify\Seo\Validation\DTO\SeoCompanionDiagnosticDTO;
use Maatify\Seo\Validation\DTO\SeoDiagnosticTargetDTO;

/**
 * Finds the paths that the `*` group of robots.txt blocks, and that a crawler with its own group can still open.
 *
 * @internal
 */
final class RobotsGroupComparison
{
    /** The name that sets a rule for AI training instead of naming a crawler. */
    private const AI_TRAINING = '__usage_ai-training';

    /** Keeps the comparison of a large file to a few seconds at most. */
    private const MAX_STEPS = 1_500_000;

    /** No real page has a longer address, and long paths would make each comparison slow. */
    private const MAX_PATH_LENGTH = 2_000;

    /** Each crawler repeats the paths in its message. */
    private const MAX_SHOWN_LENGTH = 200;

    /** @var array<array-key, array{name: string, line: int, groups: array<int, true>}> each crawler, by its name in lower case */
    private array $crawlers = [];

    /**
     * @var array<int, array<string, array{allow: bool, pattern: string, path: string}>> the rules by the number of the group,
     *   then by `+` for Allow or `-` for Disallow and the pattern
     */
    private array $rules = [];

    /** @var array<int, int> the length of all rules of a group */
    private array $sizes = [];

    private int $group = 0;
    private bool $groupHasRules = true;
    private int $steps = 0;

    /** Call this and addRule() in the order of the lines. User-agent lines that follow each other share one group. */
    public function addCrawler(string $name, int $line): void
    {
        // Lines of User-agent that follow each other share one group.
        if ($this->groupHasRules) {
            $this->group++;
            $this->groupHasRules = false;
        }

        $key = strtolower($name);
        $this->crawlers[$key] ??= ['name' => $name, 'line' => $line, 'groups' => []];
        $this->crawlers[$key]['groups'][$this->group] = true;
    }

    /**
     * Adds a rule to the group of the last crawlers. A path that is longer than 2,000 bytes, or does not start with `/` or `*`,
     * is ignored.
     */
    public function addRule(bool $allow, string $path): void
    {
        $this->groupHasRules = true;
        if (strlen($path) > self::MAX_PATH_LENGTH || (!str_starts_with($path, '/') && !str_starts_with($path, '*'))) {
            return;
        }

        $pattern = self::pattern($path);
        $this->rules[$this->group][($allow ? '+' : '-') . $pattern] ??= ['allow' => $allow, 'pattern' => $pattern, 'path' => $path];
        $this->sizes[$this->group] = ($this->sizes[$this->group] ?? 0) + strlen($pattern);
    }

    /**
     * Returns a note for each crawler that can open blocked paths, at most $limit, and one more diagnostic when the comparison
     * stopped early.
     *
     * @return list<SeoCompanionDiagnosticDTO>
     */
    public function diagnostics(int $limit): array
    {
        $blocked = $this->pathsOfWildcardGroup();
        $diagnostics = [];
        $results = [];
        $resultKeys = [];
        foreach ($blocked === [] && !$this->isTooLong() ? [] : $this->crawlers as $crawler) {
            // This name sets a rule for AI training, and is not a crawler.
            if (preg_match('/\A[-A-Za-z_]+\z/', $crawler['name']) !== 1 || strcasecmp($crawler['name'], self::AI_TRAINING) === 0) {
                continue;
            }

            // Crawlers of one group, and groups with the same rules, have the same result.
            $groupKey = implode(',', array_keys($crawler['groups']));
            if (!isset($resultKeys[$groupKey])) {
                $rules = $this->rulesOf($crawler['groups']);
                $resultKeys[$groupKey] = hash('sha256', implode("\n", array_keys($rules)));
                $results[$resultKeys[$groupKey]] ??= $this->openPaths($blocked, $rules);
            }
            $open = $results[$resultKeys[$groupKey]];
            if ($this->isTooLong() || ($open['count'] > 0 && count($diagnostics) >= $limit)) {
                $diagnostics[] = new SeoCompanionDiagnosticDTO(
                    code: 'robots_rfc9309_diagnostics_limit_reached',
                    severity: 'info',
                    message: "The document has too many problems or rules to compare all of its groups. The group of line {$crawler['line']} and the groups after it were not compared with the * group.",
                    field: 'document',
                    origin: 'protocol',
                    profile: 'rfc9309',
                    target: new SeoDiagnosticTargetDTO('robots_document'),
                );
                break;
            }
            if ($open['count'] === 0) {
                continue;
            }

            $more = $open['count'] - count($open['paths']);
            $diagnostics[] = new SeoCompanionDiagnosticDTO(
                code: 'robots_rfc9309_group_without_wildcard_rules',
                severity: 'info',
                message: "{$crawler['name']} follows only its own group, which does not block these paths of the * group: "
                    . implode(', ', $open['paths']) . ($more > 0 ? ", and {$more} more" : '') . '. Check that it may open them.',
                field: 'user_agent',
                origin: 'protocol',
                profile: 'rfc9309',
                target: new SeoDiagnosticTargetDTO('robots_rule', line: $crawler['line']),
            );
        }

        return $diagnostics;
    }

    /**
     * Returns the Disallow rules of the `*` group, without those that an Allow of the same group opens again, and without a
     * rule that closes the whole site.
     *
     * @return list<array{allow: bool, pattern: string, path: string}>
     */
    private function pathsOfWildcardGroup(): array
    {
        $rules = $this->rulesOf($this->crawlers['*']['groups'] ?? []);
        $allowed = array_filter($rules, static fn(array $rule): bool => $rule['allow']);
        $longestAllow = self::longestAllow($rules);
        $blocked = [];
        foreach ($rules as $rule) {
            if ($this->isTooLong()) {
                break;
            }
            // Closing the whole site and opening it for some crawlers is a choice, not a forgotten rule.
            if (!$rule['allow'] && rtrim($rule['pattern'], '*') !== '/' && ($longestAllow < strlen($rule['pattern']) || !$this->isOpenedAgain($rule['pattern'], $allowed))) {
                $blocked[] = $rule;
            }
        }

        return $blocked;
    }

    /** @param array<string, array{allow: bool, pattern: string, path: string}> $allowed */
    private function isOpenedAgain(string $pattern, array $allowed): bool
    {
        $sample = self::samplePath($pattern);
        foreach ($allowed as $rule) {
            $this->steps++;
            if ($this->isTooLong()) {
                break;
            }
            if (strlen($rule['pattern']) >= strlen($pattern) && $this->matches($rule['pattern'], $sample)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, true> $groups
     * @return array<string, array{allow: bool, pattern: string, path: string}>
     */
    private function rulesOf(array $groups): array
    {
        $rules = [];
        foreach (array_keys($groups) as $group) {
            // Putting many rules together, and making a key from them, also takes time.
            $this->steps += 1 + count($this->rules[$group] ?? []) + intdiv($this->sizes[$group] ?? 0, 50);
            if ($this->isTooLong()) {
                break;
            }
            $rules += $this->rules[$group] ?? [];
        }

        return $rules;
    }

    /**
     * @param list<array{allow: bool, pattern: string, path: string}> $blocked
     * @param array<string, array{allow: bool, pattern: string, path: string}> $rules the rules of the crawler
     * @return array{count: int, paths: list<string>} the number of open paths, and the first three
     */
    private function openPaths(array $blocked, array $rules): array
    {
        $count = 0;
        $paths = [];
        foreach ($blocked as $rule) {
            $this->steps++;
            if ($this->isTooLong()) {
                break;
            }
            // The crawler has the same rule. Only an Allow that is at least as long wins against it, and that is a choice.
            if (isset($rules['-' . $rule['pattern']])) {
                continue;
            }
            if ($this->isForgotten($rule['pattern'], $rules)) {
                $count++;
                if ($count <= 3) {
                    $paths[] = ReadableText::from($rule['path'], self::MAX_SHOWN_LENGTH);
                }
            }
        }

        return ['count' => $count, 'paths' => $paths];
    }

    /**
     * The longest rule that matches wins, and Allow wins against a Disallow of the same length.
     *
     * @param array<string, array{allow: bool, pattern: string, path: string}> $rules
     */
    private function isForgotten(string $pattern, array $rules): bool
    {
        $sample = self::samplePath($pattern);
        $length = -1;
        $isAllowed = true;
        foreach ($rules as $rule) {
            $this->steps++;
            if ($this->isTooLong()) {
                break;
            }
            $ruleLength = strlen($rule['pattern']);
            if (($ruleLength > $length || ($ruleLength === $length && $rule['allow'])) && $this->matches($rule['pattern'], $sample)) {
                $length = $ruleLength;
                $isAllowed = $rule['allow'];
            }
        }

        // An Allow for this very path is a choice, not a forgotten rule.
        return $isAllowed && $length < strlen(rtrim($pattern, '*'));
    }

    /** Follows section 2.2.2 of RFC 9309: `%c3` equals `%C3`, `é` equals `%C3%A9`, and `%61` equals `a`. */
    private static function pattern(string $path): string
    {
        $path = (string) preg_replace_callback('/[^\x21-\x7E]+/', static fn(array $match): string => rawurlencode($match[0]), $path);
        $path = (string) preg_replace_callback('/%[0-9a-f]{2}/i', static function (array $match): string {
            $character = rawurldecode($match[0]);

            return preg_match('/\A[A-Za-z0-9._~-]\z/', $character) === 1 ? $character : strtoupper($match[0]);
        }, $path);

        return (string) preg_replace('/\*{2,}/', '*', str_starts_with($path, '*') ? '/' . $path : $path);
    }

    /** @param array<string, array{allow: bool, pattern: string, path: string}> $rules */
    private static function longestAllow(array $rules): int
    {
        $longest = -1;
        foreach ($rules as $rule) {
            $longest = $rule['allow'] ? max($longest, strlen($rule['pattern'])) : $longest;
        }

        return $longest;
    }

    private function isTooLong(): bool
    {
        return $this->steps > self::MAX_STEPS;
    }

    /** One path that the pattern matches. No pattern holds the character \x01, so no rule names this path by chance. */
    private static function samplePath(string $pattern): string
    {
        return str_replace('*', "\x01", str_ends_with($pattern, '$') ? substr($pattern, 0, -1) : $pattern . "\x01");
    }

    /**
     * Matches a path from its start by RFC 9309: `*` stands for any text, and `$` at the end of the pattern for the end of the
     * path. It adds its cost to $steps.
     */
    private function matches(string $pattern, string $path): bool
    {
        $this->steps += 1 + intdiv(strlen($pattern) + strlen($path), str_contains($pattern, '*') ? 10 : 50);
        $toEnd = str_ends_with($pattern, '$');
        $parts = explode('*', $toEnd ? substr($pattern, 0, -1) : $pattern);
        $first = array_shift($parts);
        if (!str_starts_with($path, $first)) {
            return false;
        }

        $position = strlen($first);
        $last = $toEnd ? array_pop($parts) : null;
        foreach ($parts as $part) {
            $found = $part === '' ? $position : strpos($path, $part, $position);
            if ($found === false) {
                return false;
            }
            $position = $found + strlen($part);
        }

        if (!$toEnd) {
            return true;
        }

        return $last === null ? $path === $first : strlen($path) - strlen($last) >= $position && str_ends_with($path, $last);
    }
}
