<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Robots\Service\RobotsTxtText;

/** The content of a robots.txt file: rule groups, sitemap URLs, and comments. */
final readonly class RobotsTxtDTO implements \JsonSerializable
{
    /** The longest rule. Yandex reads a whole line of at most 500 characters, and `Clean-param: ` takes 13 of them. */
    private const MAX_CLEAN_PARAM_LENGTH = 500 - 13;

    /** @var list<string> */
    public array $sitemaps;

    /**
     * @param list<RobotsRuleDTO> $rules
     * @param list<string> $sitemaps absolute HTTP or HTTPS URLs without a part from `#` on; the spaces around them are removed
     * @param list<string> $comments lines at the top of the file, without the `#` at the start
     * @param list<string> $cleanParams Query parameters that Yandex ignores, joined with `&`, with an optional start of the path, such as
     *   `ref&sort /shop/`. Without a path, the rule is for the whole site. Each rule has at most 487 characters.
     * @throws SeoInvalidArgumentException when an entry breaks these rules, or holds a control character, such as a line break
     */
    public function __construct(
        public array $rules = [],
        array $sitemaps = [],
        public array $comments = [],
        public array $cleanParams = [],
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

        foreach ($this->cleanParams as $index => $cleanParam) {
            self::assertCleanParam($cleanParam, "cleanParam {$index}");
        }
    }

    private static function assertCleanParam(mixed $cleanParam, string $field): void
    {
        $cleanParam = RobotsTxtText::requireLine($cleanParam, $field);
        if (preg_match('/\A[!-~]+(?: [!-~]+)?\z/', $cleanParam) !== 1 || preg_match('~\A[^\s&#?=/]+(?:&[^\s&#?=/]+)*(?: /[^\s#?]*)?\z~', $cleanParam) !== 1) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be names joined with &, and an optional path after one space, such as ref&sort /shop/. Encode other letters than English ones.');
        }
        if (strlen($cleanParam) > self::MAX_CLEAN_PARAM_LENGTH) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must have at most ' . self::MAX_CLEAN_PARAM_LENGTH . ' characters. Split the names into more rules.');
        }
    }

    private static function assertRule(mixed $rule, string $field): void
    {
        if (!$rule instanceof RobotsRuleDTO) {
            throw SeoInvalidArgumentException::invalidValue($field, 'must be a RobotsRuleDTO, ' . get_debug_type($rule) . ' given.');
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'rules' => $this->rules,
            'sitemaps' => $this->sitemaps,
            'comments' => $this->comments,
            'clean_params' => $this->cleanParams,
        ];
    }
}
