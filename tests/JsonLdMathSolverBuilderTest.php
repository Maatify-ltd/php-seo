<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\MathSolverJsonLdBuilder;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function mathSolverAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

// The example with two solver actions of Google's math solver page.
$schema = (new MathSolverJsonLdBuilder())
    ->setName('An awesome math solver')
    ->setUrl('https://www.mathdomain.com/')
    ->setUsageInfo('https://www.mathdomain.com/privacy')
    ->setInLanguage('en')
    ->setAssesses(['Polynomial Equation', 'Derivative'])
    ->addSolveMathAction('https://mathdomain.com/solve?q={math_expression_string}', ['Polynomial Equation', 'Derivative'])
    ->addSolveMathAction('https://mathdomain.com/trig?q={term}', expressionParameter: 'term')
    ->toArray();
mathSolverAssertSame('the whole solver', [
    '@context' => 'https://schema.org',
    '@type' => ['MathSolver', 'LearningResource'],
    'learningResourceType' => 'Math Solver',
    'name' => 'An awesome math solver',
    'url' => 'https://www.mathdomain.com/',
    'usageInfo' => 'https://www.mathdomain.com/privacy',
    'inLanguage' => 'en',
    'assesses' => ['Polynomial Equation', 'Derivative'],
    'potentialAction' => [
        ['@type' => 'SolveMathAction', 'target' => 'https://mathdomain.com/solve?q={math_expression_string}', 'mathExpression-input' => 'required name=math_expression_string', 'eduQuestionType' => ['Polynomial Equation', 'Derivative']],
        ['@type' => 'SolveMathAction', 'target' => 'https://mathdomain.com/trig?q={term}', 'mathExpression-input' => 'required name=term'],
    ],
], $schema);

$issues = array_filter(
    SeoMetaValidator::validate(['jsonLd' => [$schema]])->toArray()['issues'],
    static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
);
mathSolverAssertSame('no JSON-LD issue', [], $issues);

// A filtered list of problem types stays a list.
$action = (new MathSolverJsonLdBuilder())->addSolveMathAction('https://mathdomain.com/a?q={math_expression_string}', array_filter(['', 'Derivative', 'Integral']))->toJson(JSON_UNESCAPED_SLASHES);
mathSolverAssertSame('a list with gaps', true, str_contains($action, '"eduQuestionType":["Derivative","Integral"]'));

// An action as an array gets its type, and stays when another one is added.
$action = (new MathSolverJsonLdBuilder())
    ->setPotentialAction(['target' => 'https://mathdomain.com/a?q={q}', 'mathExpression-input' => 'required name=q'])
    ->addSolveMathAction('https://mathdomain.com/b?q={math_expression_string}', 'Derivative')
    ->get('potentialAction');
mathSolverAssertSame('two actions', [
    ['target' => 'https://mathdomain.com/a?q={q}', 'mathExpression-input' => 'required name=q', '@type' => 'SolveMathAction'],
    ['@type' => 'SolveMathAction', 'target' => 'https://mathdomain.com/b?q={math_expression_string}', 'mathExpression-input' => 'required name=math_expression_string', 'eduQuestionType' => 'Derivative'],
], $action);

echo "JsonLdMathSolverBuilderTest passed.\n";
