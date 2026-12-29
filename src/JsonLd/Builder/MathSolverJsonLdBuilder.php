<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a MathSolver: a tool that solves math problems step by step. Google reads it on the home page of the tool. */
final class MathSolverJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => ['MathSolver', 'LearningResource'],
            'learningResourceType' => 'Math Solver',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /** The URL of the privacy policy. */
    public function setUsageInfo(string $usageInfo): static
    {
        return $this->set('usageInfo', $usageInfo);
    }

    /**
     * The languages of the tool, such as `en`.
     *
     * @param string|array<int, string> $inLanguage
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setInLanguage(string|array $inLanguage): static
    {
        return $this->set('inLanguage', $this->requireTexts($inLanguage, 'inLanguage'));
    }

    /**
     * The problem types, such as `Polynomial Equation`, of a page that also has HowTo data for one problem.
     *
     * @param string|array<int, string> $assesses
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAssesses(string|array $assesses): static
    {
        return $this->set('assesses', $this->requireTexts($assesses, 'assesses'));
    }

    /**
     * `SolveMathAction` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $potentialAction
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPotentialAction(array|JsonLdBuilderInterface $potentialAction): static
    {
        return $this->set('potentialAction', $this->normalizeTypedValues($potentialAction, 'SolveMathAction'));
    }

    /**
     * Adds a page that solves an expression, next to those that are already there.
     *
     * @param string $targetUrlTemplate the URL with the parameter in braces, such as `https://example.com/solve?q={math_expression_string}`
     * @param string|array<int, string>|null $eduQuestionType the problem types that the page solves, such as `Polynomial Equation`
     * @param string $expressionParameter the name inside the braces. It is not checked.
     * @throws SeoInvalidArgumentException When the list of problem types holds null, a boolean, or an unsupported object.
     */
    public function addSolveMathAction(string $targetUrlTemplate, string|array|null $eduQuestionType = null, string $expressionParameter = 'math_expression_string'): static
    {
        $action = [
            '@type' => 'SolveMathAction',
            'target' => $targetUrlTemplate,
            'mathExpression-input' => 'required name=' . $expressionParameter,
        ];
        if ($eduQuestionType !== null) {
            $action['eduQuestionType'] = is_array($eduQuestionType) ? $this->requireTexts(array_values($eduQuestionType), 'eduQuestionType') : $eduQuestionType;
        }

        return $this->appendValue('potentialAction', $action);
    }
}
