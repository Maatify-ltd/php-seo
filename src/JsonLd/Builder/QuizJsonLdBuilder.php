<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasNestedTypeNormalization;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Builds a Quiz: flashcards about one subject, each with a question and its answer. */
final class QuizJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasNestedTypeNormalization;

    /** For each type, the default type of each property that holds nodes. */
    private const PARTS = [
        'Question' => ['acceptedAnswer' => 'Answer'],
    ];

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Quiz',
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

    /**
     * The concept that the quiz is about. Text is its name.
     * `Thing` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $about
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAbout(string|array|JsonLdBuilderInterface $about): static
    {
        return $this->set('about', $this->normalizeTypedValues($about, 'Thing'));
    }

    /**
     * `AlignmentObject` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $educationalAlignment
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setEducationalAlignment(array|JsonLdBuilderInterface $educationalAlignment): static
    {
        return $this->set('educationalAlignment', $this->normalizeTypedValues($educationalAlignment, 'AlignmentObject'));
    }

    /**
     * Adds a field of study, a grade, or a standard next to those that are already there.
     *
     * @param string $alignmentType `educationalSubject` for a field of study, or `educationalLevel` for a grade or a standard
     */
    public function addEducationalAlignment(string $alignmentType, string $targetName): static
    {
        return $this->appendValue('educationalAlignment', [
            '@type' => 'AlignmentObject',
            'alignmentType' => $alignmentType,
            'targetName' => $targetName,
        ]);
    }

    /**
     * Sets the questions of the quiz. Adds the missing types of each question and its answer. An answer that is text stays text.
     *
     * Google needs `eduQuestionType` with the value `Flashcard` in each question. addFlashcard() writes it.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasPart
     * @throws SeoInvalidArgumentException When a list, also one inside a node, holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setHasPart(array|JsonLdBuilderInterface $hasPart): static
    {
        return $this->set('hasPart', $this->normalizeNestedTypes($hasPart, 'Question', self::PARTS));
    }

    /** Adds a flashcard next to the questions that are already there. */
    public function addFlashcard(string $question, string $answer): static
    {
        return $this->appendValue('hasPart', [
            '@type' => 'Question',
            'eduQuestionType' => 'Flashcard',
            'text' => $question,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
        ]);
    }
}
