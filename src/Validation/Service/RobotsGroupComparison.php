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
    /** Keeps the comparison of a large file under about a second. */
    private const MAX_STEPS = 1_500_000;

    /** @var array<array-key, array{name: string, line: int, groups: array<int, true>}> each crawler, by its name in lower case */
    private array $crawlers = [];

    /** @var array<int, array<string, array{allow: bool, pattern: string, path: string}>> */
    private array $rules = [];

    private int $group = 0;
    private bool $groupHasRules = true;
    private int $steps = 0;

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

    public function addRule(bool $allow, string $path): void
    {
        $this->groupHasRules = true;
        if (!str_starts_with($path, '/') && !str_starts_with($path, '*')) {
            return;
        }

        $pattern = self::pattern($path);
        $this->rules[$this->group][($allow ? '+' : '-') . $pattern] ??= ['allow' => $allow, 'pattern' => $pattern, 'path' => $path];
    }

    /** @return list<SeoCompanionDiagnosticDTO> */
    public function diagnostics(int $limit): array
    {
        $blocked = $this->pathsOfWildcardGroup();
        $diagnostics = [];
        $results = [];
        $resultKeys = [];
        foreach ($blocked === [] ? [] : $this->crawlers as $crawler) {
            if (preg_match('/\A[-A-Za-z_]+\z/', $crawler['name']) !== 1) {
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
            if ($this->steps > self::MAX_STEPS || ($open['count'] > 0 && count($diagnostics) >= $limit)) {
                $diagnostics[] = new SeoCompanionDiagnosticDTO(
                    code: 'robots_rfc9309_diagnostics_limit_reached',
                    severity: 'info',
                    message: "The document is too large to compare all of its groups. The group of line {$crawler['line']} and the groups after it were not compared with the * group.",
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

    /** @return list<array{allow: bool, pattern: string, path: string}> */
    private function pathsOfWildcardGroup(): array
    {
        $rules = $this->rulesOf($this->crawlers['*']['groups'] ?? []);
        $allowed = array_filter($rules, static fn(array $rule): bool => $rule['allow']);
        $blocked = [];
        foreach ($rules as $rule) {
            // Closing the whole site and opening it for some crawlers is a choice, not a forgotten rule.
            if (!$rule['allow'] && rtrim($rule['pattern'], '*') !== '/' && !$this->isOpenedAgain($rule['pattern'], $allowed)) {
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
            $rules += $this->rules[$group] ?? [];
        }
        $this->steps += count($rules);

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
        $hasAllow = array_filter($rules, static fn(array $rule): bool => $rule['allow']) !== [];
        foreach ($blocked as $rule) {
            if ($this->steps > self::MAX_STEPS) {
                break;
            }
            if (!$hasAllow && isset($rules['-' . $rule['pattern']])) {
                $this->steps++;
                continue;
            }
            if ($this->isForgotten($rule['pattern'], $rules)) {
                $count++;
                if ($count <= 3) {
                    $paths[] = ReadableText::from($rule['path']);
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

    /** One path that the pattern matches. */
    private static function samplePath(string $pattern): string
    {
        return str_replace('*', 'x', str_ends_with($pattern, '$') ? substr($pattern, 0, -1) : $pattern . 'x');
    }

    private function matches(string $pattern, string $path): bool
    {
        $this->steps += 1 + intdiv(strlen($pattern) + strlen($path), str_contains($pattern, '*') ? 10 : 50);
        if ($this->steps > self::MAX_STEPS) {
            return false;
        }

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
