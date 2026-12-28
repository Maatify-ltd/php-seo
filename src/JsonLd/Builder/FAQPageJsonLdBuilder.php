<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds an FAQPage: questions with the site's own answers. For answers from users, use QAPageJsonLdBuilder. */
final class FAQPageJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => [],
        ]);
    }

    public function addQuestion(string $name, string $acceptedAnswerText): static
    {
        return $this->addQuestionArray([
            '@type' => 'Question',
            'name' => $name,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $acceptedAnswerText,
            ],
        ]);
    }

    /** @param array<string, mixed>|JsonLdBuilderInterface $question */
    public function addQuestionArray(array|JsonLdBuilderInterface $question): static
    {
        return $this->appendNormalized('mainEntity', $this->normalizeQuestion($question), $this->normalizeQuestion(...));
    }

    /**
     * Replaces the questions. addQuestion() and addQuestionArray() add one.
     *
     * @param array<string, mixed>|array<int, array<string, mixed>|JsonLdBuilderInterface> $questions a list, or one node
     */
    public function setMainEntity(array $questions): static
    {
        $normalizedQuestions = [];
        foreach ($this->requireItems($questions, 'mainEntity') as $question) {
            $normalizedQuestions[] = $this->normalizeQuestion($question);
        }

        return $this->set('mainEntity', $normalizedQuestions);
    }

    public function clearQuestions(): static
    {
        return $this->set('mainEntity', []);
    }

    private function normalizeQuestion(mixed $question): mixed
    {
        if (!is_array($question)) {
            return $question;
        }

        if ($this->isContainer($question)) {
            /** @var array<string, mixed> $question */
            return $this->mapContainer($question, fn(array $item): array => (array) $this->normalizeQuestion($item));
        }

        foreach (['acceptedAnswer', 'suggestedAnswer'] as $property) {
            if (is_array($question[$property] ?? null) || is_string($question[$property] ?? null)) {
                /** @var string|array<string, mixed>|list<mixed> $answer */
                $answer = $question[$property];
                $question[$property] = $this->normalizeTypedValues($answer, 'Answer', 'text');
            }
        }

        /** @var array<string, mixed> $question */
        return $this->defaultTypedValue($question, 'Question');
    }
}
