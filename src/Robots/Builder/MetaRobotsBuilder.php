<?php

declare(strict_types=1);

namespace Maatify\Seo\Robots\Builder;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * Builds an ordered, duplicate-free robots meta directive list.
 */
final class MetaRobotsBuilder
{
    private const DIRECTIVE_ALL = 'all';
    private const DIRECTIVE_NONE = 'none';
    private const DIRECTIVE_INDEX = 'index';
    private const DIRECTIVE_NOINDEX = 'noindex';
    private const DIRECTIVE_INDEXIFEMBEDDED = 'indexifembedded';
    private const DIRECTIVE_FOLLOW = 'follow';
    private const DIRECTIVE_NOFOLLOW = 'nofollow';
    private const DIRECTIVE_NOARCHIVE = 'noarchive';
    private const DIRECTIVE_NOSNIPPET = 'nosnippet';
    private const DIRECTIVE_NOIMAGEINDEX = 'noimageindex';
    private const DIRECTIVE_NOTRANSLATE = 'notranslate';
    private const PREFIX_MAX_SNIPPET = 'max-snippet:';
    private const PREFIX_MAX_IMAGE_PREVIEW = 'max-image-preview:';
    private const PREFIX_MAX_VIDEO_PREVIEW = 'max-video-preview:';
    private const PREFIX_UNAVAILABLE_AFTER = 'unavailable_after:';
    private const PREFIX_AI_TRAINING = 'ai-training:';
    private const PREFIX_AI_GROUNDING = 'ai-grounding:';
    /** The rules with a value that holds no upper-case letter. A second value replaces the first. */
    private const VALUE_PREFIXES = [
        self::PREFIX_MAX_SNIPPET,
        self::PREFIX_MAX_IMAGE_PREVIEW,
        self::PREFIX_MAX_VIDEO_PREVIEW,
        self::PREFIX_AI_TRAINING,
        self::PREFIX_AI_GROUNDING,
    ];

    /** @var list<string> */
    private array $directives = [];

    public function __construct() {}

    /**
     * Allow search engines to index the page and remove any noindex directive.
     */
    public function index(): static
    {
        return $this->expandCombined()->addExclusive(self::DIRECTIVE_INDEX, [self::DIRECTIVE_NOINDEX]);
    }

    /**
     * Prevent search engines from indexing the page and remove any index directive.
     */
    public function noIndex(): static
    {
        return $this->expandCombined()->addExclusive(self::DIRECTIVE_NOINDEX, [self::DIRECTIVE_INDEX]);
    }

    /**
     * Allow search engines to follow links and remove any nofollow directive.
     */
    public function follow(): static
    {
        return $this->expandCombined()->addExclusive(self::DIRECTIVE_FOLLOW, [self::DIRECTIVE_NOFOLLOW]);
    }

    /**
     * Prevent search engines from following links and remove any follow directive.
     */
    public function noFollow(): static
    {
        return $this->expandCombined()->addExclusive(self::DIRECTIVE_NOFOLLOW, [self::DIRECTIVE_FOLLOW]);
    }

    /**
     * Tell search engines not to keep a cached copy of the page.
     *
     * Google does not use this rule. For the AI answers and AI training of Microsoft, use `aiGrounding()` and `aiTraining()`.
     */
    public function noArchive(): static
    {
        return $this->add(self::DIRECTIVE_NOARCHIVE);
    }

    /**
     * Allow indexing of embedded content when the page itself is noindexed.
     */
    public function indexifembedded(): static
    {
        return $this->add(self::DIRECTIVE_INDEXIFEMBEDDED);
    }

    /**
     * Prevent search engines from showing text snippets or video previews.
     */
    public function noSnippet(): static
    {
        return $this->add(self::DIRECTIVE_NOSNIPPET);
    }

    /**
     * Prevent search engines from indexing images on the page.
     */
    public function noImageIndex(): static
    {
        return $this->add(self::DIRECTIVE_NOIMAGEINDEX);
    }

    /**
     * Prevent search engines from offering translated versions of the page.
     */
    public function noTranslate(): static
    {
        return $this->add(self::DIRECTIVE_NOTRANSLATE);
    }

    /**
     * Set the maximum snippet length in characters. 0 allows no snippet.
     *
     * @throws SeoInvalidArgumentException When $value is less than -1.
     */
    public function maxSnippet(int $value): static
    {
        $this->assertAtLeastMinusOne($value, 'max-snippet');

        return $this->replacePrefixed(self::PREFIX_MAX_SNIPPET, self::PREFIX_MAX_SNIPPET . $value);
    }

    /**
     * Set the maximum image preview size.
     *
     * @throws SeoInvalidArgumentException When $value is not none, standard, or large.
     */
    public function maxImagePreview(string $value): static
    {
        if (!in_array($value, ['none', 'standard', 'large'], true)) {
            throw SeoInvalidArgumentException::invalidValue('max-image-preview', 'Allowed values are: none, standard, large.');
        }

        return $this->replacePrefixed(self::PREFIX_MAX_IMAGE_PREVIEW, self::PREFIX_MAX_IMAGE_PREVIEW . $value);
    }

    /**
     * Set the maximum video preview length in seconds. 0 allows no video preview.
     *
     * @throws SeoInvalidArgumentException When $value is less than -1.
     */
    public function maxVideoPreview(int $value): static
    {
        $this->assertAtLeastMinusOne($value, 'max-video-preview');

        return $this->replacePrefixed(self::PREFIX_MAX_VIDEO_PREVIEW, self::PREFIX_MAX_VIDEO_PREVIEW . $value);
    }

    /**
     * Tell search engines not to show the page after a date, such as `31-Dec-2026 23:59:59 GMT`.
     * The date is written as given, without a check, and replaces the one of an earlier call.
     */
    public function unavailableAfter(string $value): static
    {
        return $this->replacePrefixed(self::PREFIX_UNAVAILABLE_AFTER, self::PREFIX_UNAVAILABLE_AFTER . $value);
    }

    /**
     * Tell Microsoft whether the page may train generative AI models: `allow`, which is the default, or `disallow`.
     *
     * Microsoft reads this rule in a tag with the name `bingbot`, so write it with `toHtml('bingbot')`.
     *
     * @throws SeoInvalidArgumentException When $value is not allow or disallow.
     */
    public function aiTraining(string $value): static
    {
        if (!in_array($value, ['allow', 'disallow'], true)) {
            throw SeoInvalidArgumentException::invalidValue('ai-training', 'Allowed values are: allow, disallow.');
        }

        return $this->replacePrefixed(self::PREFIX_AI_TRAINING, self::PREFIX_AI_TRAINING . $value);
    }

    /**
     * Tell Microsoft whether AI answers, such as those of Copilot, may use the page.
     *
     * `allow` is the default. `disallowextended` allows it in the products of Microsoft, but not in the services that it
     * sells to others. `disallow` forbids both. Microsoft reads this rule in a tag with the name `bingbot`, so write it
     * with `toHtml('bingbot')`.
     *
     * @throws SeoInvalidArgumentException When $value is not allow, disallowextended, or disallow.
     */
    public function aiGrounding(string $value): static
    {
        if (!in_array($value, ['allow', 'disallowextended', 'disallow'], true)) {
            throw SeoInvalidArgumentException::invalidValue('ai-grounding', 'Allowed values are: allow, disallowextended, disallow.');
        }

        return $this->replacePrefixed(self::PREFIX_AI_GROUNDING, self::PREFIX_AI_GROUNDING . $value);
    }

    /**
     * Add an arbitrary directive while preserving uniqueness and known exclusivity rules.
     * Unlike the methods with a value, such as maxSnippet(), it does not check the value. A blank text adds nothing.
     *
     * `none` means `noindex, nofollow`, and `all` means `index, follow`, so each one replaces those four rules.
     * Known names are not case-sensitive. A comma separates directives, but all text after `unavailable_after:` belongs to its date, because a date
     * can contain a comma. Give that directive last or in its own call.
     */
    public function add(string $directive): static
    {
        foreach ($this->splitAtCommas($directive) as $single) {
            $this->addSingle($single);
        }

        return $this;
    }

    /** @return list<string> one rule in each entry. A comma inside an `unavailable_after` date stays. */
    private function splitAtCommas(string $directives): array
    {
        $date = [];
        if (preg_match('/(?:^|,)\s*unavailable_after\s*:/i', $directives, $match, PREG_OFFSET_CAPTURE) === 1) {
            $date = [ltrim(substr($directives, $match[0][1]), ',')];
            $directives = substr($directives, 0, $match[0][1]);
        }

        return array_map(trim(...), [...explode(',', $directives), ...$date]);
    }

    /** @return list<string> the rules of the text as add() stores them */
    private function storedRules(string $directives): array
    {
        $rules = array_filter($this->splitAtCommas($directives), static fn(string $rule): bool => !BlankText::isBlank($rule));

        return array_values(array_map($this->withKnownNameInLowerCase(...), $rules));
    }

    private function addSingle(string $directive): static
    {
        if ($directive === '') {
            return $this;
        }

        $directive = $this->withKnownNameInLowerCase($directive);

        return match ($directive) {
            self::DIRECTIVE_ALL, self::DIRECTIVE_NONE => $this->addExclusive($directive, [
                self::DIRECTIVE_ALL,
                self::DIRECTIVE_NONE,
                self::DIRECTIVE_INDEX,
                self::DIRECTIVE_NOINDEX,
                self::DIRECTIVE_FOLLOW,
                self::DIRECTIVE_NOFOLLOW,
            ]),
            self::DIRECTIVE_INDEX => $this->index(),
            self::DIRECTIVE_NOINDEX => $this->noIndex(),
            self::DIRECTIVE_FOLLOW => $this->follow(),
            self::DIRECTIVE_NOFOLLOW => $this->noFollow(),
            default => $this->addUniqueReplacingMatchingPrefix($directive),
        };
    }

    /** Crawlers read rule names without regard to case. A custom directive stays as given. */
    private function withKnownNameInLowerCase(string $directive): string
    {
        // `ai-training : allow` is the same rule as `ai-training:allow`.
        $lowerCase = strtolower((string) preg_replace('/\A([a-z-]+)\s*:\s*/i', '$1:', $directive));
        if (preg_match('/\Aunavailable_after\s*:/i', $directive, $match) === 1) {
            return self::PREFIX_UNAVAILABLE_AFTER . substr($directive, strlen($match[0]));
        }

        $isKnown = in_array($lowerCase, [
            self::DIRECTIVE_ALL,
            self::DIRECTIVE_NONE,
            self::DIRECTIVE_INDEX,
            self::DIRECTIVE_NOINDEX,
            self::DIRECTIVE_INDEXIFEMBEDDED,
            self::DIRECTIVE_FOLLOW,
            self::DIRECTIVE_NOFOLLOW,
            self::DIRECTIVE_NOARCHIVE,
            self::DIRECTIVE_NOSNIPPET,
            self::DIRECTIVE_NOIMAGEINDEX,
            self::DIRECTIVE_NOTRANSLATE,
        ], true);
        foreach (self::VALUE_PREFIXES as $prefix) {
            $isKnown = $isKnown || str_starts_with($lowerCase, $prefix);
        }

        return $isKnown ? $lowerCase : $directive;
    }

    /**
     * Removes a rule when present, or each rule of a text with commas. A rule that crawlers know is found as add() stores it,
     * without regard to case and spaces. A custom directive must be given as it was added.
     */
    public function remove(string $directive): static
    {
        $this->directives = array_values(array_diff($this->directives, $this->storedRules($directive)));

        return $this;
    }

    public function clear(): static
    {
        $this->directives = [];

        return $this;
    }

    /**
     * Determines whether a rule is present, or all rules of a text with commas, found in the same way as remove() finds them.
     */
    public function has(string $directive): bool
    {
        $rules = $this->storedRules($directive);

        return $rules !== [] && array_diff($rules, $this->directives) === [];
    }

    /**
     * @return list<string>
     */
    public function toArray(): array
    {
        return $this->directives;
    }

    /**
     * Render directives as a comma-separated robots content string.
     */
    public function build(): string
    {
        return implode(', ', $this->directives);
    }

    /**
     * Render directives as a comma-separated robots content string.
     */
    public function __toString(): string
    {
        return $this->build();
    }

    /**
     * Render an escaped robots meta tag. Without directives, the tag has an empty `content`.
     *
     * @param string $name `robots` for all crawlers, or one crawler, such as `googlebot` or `googlebot-news`
     * @throws SeoInvalidArgumentException when the name holds characters other than letters, digits, "-", and "_"
     */
    public function toHtml(string $name = 'robots'): string
    {
        if (preg_match('/\A[A-Za-z0-9_-]+\z/', $name) !== 1) {
            throw SeoInvalidArgumentException::invalidValue('name', 'Expected a crawler name of letters, digits, "-", and "_".');
        }

        $content = htmlspecialchars($this->build(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<meta name="' . $name . '" content="' . $content . '">';
    }

    /**
     * Split `none` or `all` into its two rules, so that changing one of them keeps the other.
     */
    private function expandCombined(): static
    {
        $expanded = [];
        foreach ($this->directives as $directive) {
            array_push($expanded, ...match ($directive) {
                self::DIRECTIVE_NONE => [self::DIRECTIVE_NOINDEX, self::DIRECTIVE_NOFOLLOW],
                self::DIRECTIVE_ALL => [self::DIRECTIVE_INDEX, self::DIRECTIVE_FOLLOW],
                default => [$directive],
            });
        }
        $this->directives = $expanded;

        return $this;
    }

    /**
     * @param list<string> $excludedDirectives
     */
    private function addExclusive(string $directive, array $excludedDirectives): static
    {
        foreach ($excludedDirectives as $excludedDirective) {
            $this->remove($excludedDirective);
        }

        return $this->addUnique($directive);
    }

    private function addUniqueReplacingMatchingPrefix(string $directive): static
    {
        foreach ([...self::VALUE_PREFIXES, self::PREFIX_UNAVAILABLE_AFTER] as $prefix) {
            if (str_starts_with($directive, $prefix)) {
                return $this->replacePrefixed($prefix, $directive);
            }
        }

        return $this->addUnique($directive);
    }

    private function replacePrefixed(string $prefix, string $directive): static
    {
        $this->directives = array_values(array_filter(
            $this->directives,
            static fn(string $existing): bool => !str_starts_with($existing, $prefix),
        ));

        return $this->addUnique($directive);
    }

    private function addUnique(string $directive): static
    {
        if (!$this->has($directive)) {
            $this->directives[] = $directive;
        }

        return $this;
    }

    private function assertAtLeastMinusOne(int $value, string $field): void
    {
        if ($value < -1) {
            throw SeoInvalidArgumentException::invalidValue($field, 'Value must be greater than or equal to -1.');
        }
    }
}
