<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\Mapper;

use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\DTO\RobotsTxtDTO;

/** Renders a RobotsTxtDTO as the text of a robots.txt file. */
final class RobotsTxtRenderer
{
    /**
     * Returns the whole robots.txt file: comments, rule groups, Clean-param lines, and sitemaps.
     * It ends with a line break, also when the DTO is empty.
     */
    public function render(RobotsTxtDTO $robotsTxt): string
    {
        $lines = [];

        foreach ($robotsTxt->comments as $comment) {
            $comment = trim($comment);
            if ($comment !== '') {
                $lines[] = "# {$comment}";
            }
        }

        if (count($lines) > 0 && (count($robotsTxt->rules) > 0 || $robotsTxt->cleanParams !== [] || count($robotsTxt->sitemaps) > 0)) {
            $lines[] = '';
        }

        $ruleBlocks = [];
        foreach ($robotsTxt->rules as $rule) {
            $ruleBlocks[] = $this->renderRule($rule);
        }

        if (count($ruleBlocks) > 0) {
            $lines[] = implode("\n\n", $ruleBlocks);
        }

        if ($robotsTxt->cleanParams !== []) {
            if (count($lines) > 0 && end($lines) !== '') {
                $lines[] = '';
            }
            foreach ($robotsTxt->cleanParams as $cleanParam) {
                $lines[] = "Clean-param: {$cleanParam}";
            }
        }

        if (count($robotsTxt->sitemaps) > 0) {
            if (count($lines) > 0 && end($lines) !== '') {
                $lines[] = '';
            }
            foreach ($robotsTxt->sitemaps as $sitemap) {
                $lines[] = "Sitemap: {$sitemap}";
            }
        }

        return trim(implode("\n", $lines)) . "\n";
    }

    /**
     * Returns the lines of one group alone, without a line break at the end.
     *
     * A group without paths gets an empty `Disallow:`, which restricts nothing. Without it, crawlers would merge its user agent into the next group.
     * A space and `#` in a path are percent-encoded.
     */
    public function renderRule(RobotsRuleDTO $rule): string
    {
        $lines = [];

        foreach ($rule->comments as $comment) {
            $comment = trim($comment);
            if ($comment !== '') {
                $lines[] = "# {$comment}";
            }
        }

        foreach ([$rule->userAgent, ...$rule->additionalUserAgents] as $userAgent) {
            $lines[] = "User-agent: {$userAgent}";
        }

        if ($rule->crawlDelay !== null) {
            $lines[] = 'Crawl-delay: ' . self::decimal($rule->crawlDelay);
        }

        if ($rule->requestRate !== null) {
            $lines[] = "Request-rate: {$rule->requestRate}";
        }

        foreach ($rule->allow as $allow) {
            $lines[] = 'Allow: ' . self::encodePath($allow);
        }

        foreach ($rule->disallow as $disallow) {
            $lines[] = $disallow === '' ? 'Disallow:' : 'Disallow: ' . self::encodePath($disallow);
        }

        if ($rule->allow === [] && $rule->disallow === []) {
            $lines[] = 'Disallow:';
        }

        return implode("\n", $lines);
    }

    /** PHP writes a very small or large float with an exponent, such as `1.0E-5`, which crawlers do not read. */
    private static function decimal(int|float $number): string
    {
        // This also removes the sign of -0.0.
        $text = $number == 0 ? '0' : (string) $number;
        if (!is_float($number) || preg_match('/\A\d(?:\.(\d+))?E([+-]\d+)\z/', $text, $parts) !== 1) {
            return $text;
        }

        return number_format($number, max(0, strlen(rtrim($parts[1], '0')) - (int) $parts[2]), '.', '');
    }

    /**
     * Crawlers read an unencoded "#" as the start of a comment, which would shorten and widen the rule. They compare a
     * path with the encoded URL, so a rule with a raw space matches nothing.
     */
    private static function encodePath(string $path): string
    {
        return str_replace(['#', ' '], ['%23', '%20'], trim($path));
    }
}
