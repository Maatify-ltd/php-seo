<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Robots\Service\RobotsTxtText;

/** The rules of one robots.txt group: its user agents and the paths that they may or may not crawl. */
final readonly class RobotsRuleDTO
{
    /**
     * The user agent of a group that says which paths may train generative AI models. It is no crawler, so it blocks no visit.
     * Microsoft follows it from February 1, 2027, and Google plans to support it in early 2027.
     * Other companies may follow it too. It comes from a draft of the IETF, which can still change.
     */
    public const AI_TRAINING = '__usage_ai-training';

    /**
     * @param string $userAgent crawler name or `*`, without `#`
     * @param list<string> $allow
     * @param list<string> $disallow An empty string is the RFC 9309 empty pattern, which restricts nothing.
     * @param int|float|null $crawlDelay
     * @param list<string> $comments
     * @param list<string> $additionalUserAgents other crawlers that follow the same rule
     */
    public function __construct(
        public string $userAgent,
        public array $allow = [],
        public array $disallow = [],
        public int|float|null $crawlDelay = null,
        public array $comments = [],
        public array $additionalUserAgents = [],
    ) {
        self::assertUserAgent($this->userAgent, 'userAgent');
        foreach ($this->additionalUserAgents as $index => $additionalUserAgent) {
            self::assertUserAgent($additionalUserAgent, "additionalUserAgents {$index}");
        }

        foreach ($this->allow as $index => $path) {
            self::assertPath($path, "allow path {$index}", 'allow path');
        }

        foreach ($this->disallow as $index => $path) {
            if ($path !== '') {
                self::assertPath($path, "disallow path {$index}", 'disallow path');
            }
        }

        foreach ($this->comments as $index => $comment) {
            RobotsTxtText::requireLine($comment, "comment {$index}");
        }

        if ($this->crawlDelay !== null && $this->crawlDelay < 0) {
            throw SeoInvalidArgumentException::invalidValue('crawlDelay', 'must be greater than or equal to 0.');
        }
    }

    /** Crawlers compare a path from its start, so a value such as `admin` matches no URL. */
    private static function assertPath(mixed $path, string $field, string $emptyField): void
    {
        $path = RobotsTxtText::requireLine($path, $field);
        if (trim($path) === '') {
            throw SeoInvalidArgumentException::emptyField($emptyField);
        }

        if (preg_match('#\A\s*[/*]#', $path) !== 1) {
            throw SeoInvalidArgumentException::invalidValue($field, "[{$path}] must start with / or *, such as /admin/.");
        }
    }

    private static function assertUserAgent(mixed $userAgent, string $field): void
    {
        $userAgent = RobotsTxtText::requireLine($userAgent, $field);
        if (trim($userAgent) === '') {
            throw SeoInvalidArgumentException::emptyField($field);
        }
        if (str_contains($userAgent, '#')) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must not contain #, which starts a comment.');
        }
    }
}
