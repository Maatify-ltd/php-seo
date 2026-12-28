<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Robots\Service\RobotsTxtText;

/** The content of a robots.txt file: rule groups, sitemap URLs, and comments. */
final readonly class RobotsTxtDTO
{
    /** @var list<string> */
    public array $sitemaps;

    /**
     * @param list<RobotsRuleDTO> $rules
     * @param list<string> $sitemaps
     * @param list<string> $comments
     */
    public function __construct(
        public array $rules = [],
        array $sitemaps = [],
        public array $comments = [],
    ) {
        foreach ($this->rules as $index => $rule) {
            self::assertRule($rule, "rule {$index}");
        }
        $trimmedSitemaps = [];
        foreach ($sitemaps as $index => $sitemapUrl) {
            RobotsTxtText::requireLine($sitemapUrl, "sitemap {$index}");
            $sitemapUrl = BlankText::trimUrl($sitemapUrl);
            if (!HttpUrlValidator::isValid($sitemapUrl)) {
                throw SeoInvalidArgumentException::invalidUrl($sitemapUrl, field: "sitemap {$index}");
            }
            // SitemapUrlMapper::toSitemapLoc() has the same rule for a sitemap file in a sitemap index.
            if (str_contains($sitemapUrl, '#')) {
                throw SeoInvalidArgumentException::invalidUrl($sitemapUrl, 'the address of a sitemap file has no part from # on.', "sitemap {$index}");
            }
            $trimmedSitemaps[] = $sitemapUrl;
        }
        $this->sitemaps = $trimmedSitemaps;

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
