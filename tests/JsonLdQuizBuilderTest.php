<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\QuizJsonLdBuilder;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function quizAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true));
    }
}

// The example of Google's education Q&A page.
$schema = (new QuizJsonLdBuilder())
    ->setName('Cell quiz')
    ->setUrl('https://example.com/quiz')
    ->setAbout('Cell Transport')
    ->addEducationalAlignment('educationalSubject', 'Biology')
    ->addEducationalAlignment('educationalLevel', 'Fifth grade')
    ->addFlashcard('This is some fact about receptor molecules.', 'receptor molecules')
    ->addFlashcard('This is some fact about the cell membrane.', 'cell membrane')
    ->toArray();
quizAssertSame('the whole quiz', [
    '@context' => 'https://schema.org',
    '@type' => 'Quiz',
    'name' => 'Cell quiz',
    'url' => 'https://example.com/quiz',
    'about' => ['@type' => 'Thing', 'name' => 'Cell Transport'],
    'educationalAlignment' => [
        ['@type' => 'AlignmentObject', 'alignmentType' => 'educationalSubject', 'targetName' => 'Biology'],
        ['@type' => 'AlignmentObject', 'alignmentType' => 'educationalLevel', 'targetName' => 'Fifth grade'],
    ],
    'hasPart' => [
        ['@type' => 'Question', 'eduQuestionType' => 'Flashcard', 'text' => 'This is some fact about receptor molecules.', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'receptor molecules']],
        ['@type' => 'Question', 'eduQuestionType' => 'Flashcard', 'text' => 'This is some fact about the cell membrane.', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'cell membrane']],
    ],
], $schema);

$issues = array_filter(
    SeoMetaValidator::validate(['jsonLd' => [$schema]])->toArray()['issues'],
    static fn(array $issue): bool => str_starts_with((string) $issue['code'], 'json_ld'),
);
quizAssertSame('no JSON-LD issue', [], $issues);

// Questions and alignments as arrays: the missing types are added, and nothing else.
$question = ['text' => 'Q', 'acceptedAnswer' => ['text' => 'A']];
$typed = ['text' => 'Q', 'acceptedAnswer' => ['text' => 'A', '@type' => 'Answer'], '@type' => 'Question'];
quizAssertSame('one question', $typed, (new QuizJsonLdBuilder())->setHasPart($question)->get('hasPart'));
quizAssertSame('a list and an added flashcard', [$typed, ['@type' => 'Question', 'eduQuestionType' => 'Flashcard', 'text' => 'Q2', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'A2']]], (new QuizJsonLdBuilder())->setHasPart([$question])->addFlashcard('Q2', 'A2')->get('hasPart'));
quizAssertSame('an alignment', [['targetName' => 'Grade 7', '@type' => 'AlignmentObject'], ['@type' => 'AlignmentObject', 'alignmentType' => 'educationalSubject', 'targetName' => 'Biology']], (new QuizJsonLdBuilder())->setEducationalAlignment(['targetName' => 'Grade 7'])->addEducationalAlignment('educationalSubject', 'Biology')->get('educationalAlignment'));

echo "JsonLdQuizBuilderTest passed.\n";
