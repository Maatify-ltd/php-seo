<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Robots\Service\RobotsTxtText;

/** The rules of one robots.txt group: its user agents and the paths that they may or may not crawl. */
final readonly class RobotsRuleDTO implements \JsonSerializable
{
    /**
     * The user agent of a group that says which paths may train generative AI models. It is no crawler, so it blocks no visit.
     * It comes from an Internet-Draft, which is not yet a standard of the IETF and can still change, and each company decides whether to follow it.
     */
    public const AI_TRAINING = '__usage_ai-training';

    /**
     * @param string $userAgent crawler name or `*`, without `#`
     * @param list<string> $allow paths that start with `/` or `*`
     * @param list<string> $disallow The same kind of paths. An empty string is the RFC 9309 empty pattern, which restricts nothing.
     * @param int|float|null $crawlDelay the value of `Crawl-delay`, from 0 up; null writes no such line
     * @param list<string> $comments lines before the group, without the `#` at the start
     * @param list<string> $additionalUserAgents other crawlers that follow the same rule
     * @param string|null $requestRate How often Seznam may visit: pages, `/`, and a time in `s`, `m`, `h`, or `d`, such as `1/30s`. It can have
     *   hours in UTC, such as `1/30s 1800-1900`.
     * @throws SeoInvalidArgumentException when a value breaks these rules, or a text holds a control character, such as a line break
     */
    public function __construct(
        public string $userAgent,
        public array $allow = [],
        public array $disallow = [],
        public int|float|null $crawlDelay = null,
        public array $comments = [],
        public array $additionalUserAgents = [],
        public ?string $requestRate = null,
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
        if (is_float($this->crawlDelay) && !is_finite($this->crawlDelay)) {
            throw SeoInvalidArgumentException::invalidValue('crawlDelay', 'must be a finite number.');
        }

        $time = '(?:[01]\d|2[0-3])[0-5]\d|2400';
        if ($this->requestRate !== null && preg_match("#\A0*[1-9]\d*/0*[1-9]\d*[smhd](?: (?:{$time})-(?:{$time}))?\z#", $this->requestRate) !== 1) {
            throw SeoInvalidArgumentException::invalidValue('requestRate', 'must be a number of pages and a time, such as 1/30s, with optional hours, such as 1/30s 1800-1900.');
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

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'user_agent' => $this->userAgent,
            'allow' => $this->allow,
            'disallow' => $this->disallow,
            'crawl_delay' => $this->crawlDelay,
            'comments' => $this->comments,
            'additional_user_agents' => $this->additionalUserAgents,
            'request_rate' => $this->requestRate,
        ];
    }
}
