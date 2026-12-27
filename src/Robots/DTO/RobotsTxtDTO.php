<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\DTO;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Robots\Service\RobotsTxtText;

/** The content of a robots.txt file: rule groups, sitemap URLs, and comments. */
final readonly class RobotsTxtDTO
{
    /**
     * @param list<RobotsRuleDTO> $rules
     * @param list<string> $sitemaps
     * @param list<string> $comments
     */
    public function __construct(
        public array $rules = [],
        public array $sitemaps = [],
        public array $comments = [],
    ) {
        foreach ($this->rules as $index => $rule) {
            self::assertRule($rule, "rule {$index}");
        }
        foreach ($this->sitemaps as $index => $sitemapUrl) {
            RobotsTxtText::requireLine($sitemapUrl, "sitemap {$index}");
            if (!HttpUrlValidator::isValid($sitemapUrl)) {
                throw SeoInvalidArgumentException::invalidUrl($sitemapUrl, field: "sitemap {$index}");
            }
            // SitemapUrlMapper::toSitemapLoc() has the same rule for a sitemap file in a sitemap index.
            if (str_contains($sitemapUrl, '#')) {
                throw SeoInvalidArgumentException::invalidUrl($sitemapUrl, 'the address of a sitemap file has no part from # on.', "sitemap {$index}");
            }
        }

        foreach ($this->comments as $index => $comment) {
            RobotsTxtText::requireLine($comment, "comment {$index}");
        }
    }

    private static function assertRule(mixed $rule, string $field): void
    {
        if (!$rule instanceof RobotsRuleDTO) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a RobotsRuleDTO, ' . get_debug_type($rule) . ' given.');
        }
    }
}
