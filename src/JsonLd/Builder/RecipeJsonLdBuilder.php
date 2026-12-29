<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Builds a Recipe, with its ingredients, steps, and times. */
final class RecipeJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Recipe',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /**
     * @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }
    /**
     * Text becomes a `Person` with that name. `Person` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $author
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAuthor(string|array|JsonLdBuilderInterface $author): static
    {
        return $this->set('author', $this->normalizeTypedValues($author, 'Person'));
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    /** A duration in ISO 8601 format, such as `PT15M`. The text is not checked. */
    public function setPrepTime(string $prepTime): static
    {
        return $this->set('prepTime', $prepTime);
    }
    /** A duration in ISO 8601 format, such as `PT30M`. The text is not checked. */
    public function setCookTime(string $cookTime): static
    {
        return $this->set('cookTime', $cookTime);
    }
    /** A duration in ISO 8601 format, such as `PT45M`. The text is not checked. */
    public function setTotalTime(string $totalTime): static
    {
        return $this->set('totalTime', $totalTime);
    }
    /**
     * @param string|int|float|array<int, string|int|float> $recipeYield the number of servings, or text such as `4 servings`
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setRecipeYield(string|int|float|array $recipeYield): static
    {
        return $this->set('recipeYield', is_int($recipeYield) || is_float($recipeYield) ? $recipeYield : $this->requireTexts($recipeYield, 'recipeYield'));
    }
    public function setRecipeCategory(string $recipeCategory): static
    {
        return $this->set('recipeCategory', $recipeCategory);
    }
    public function setRecipeCuisine(string $recipeCuisine): static
    {
        return $this->set('recipeCuisine', $recipeCuisine);
    }
    /**
     * @param array<int, string> $ingredients
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setRecipeIngredient(array $ingredients): static
    {
        return $this->set('recipeIngredient', $this->requireTexts(array_values($ingredients), 'recipeIngredient'));
    }
    public function addRecipeIngredient(string $ingredient): static
    {
        return $this->appendValue('recipeIngredient', $ingredient);
    }
    /**
     * Replaces the instructions. A text in the list becomes a `HowToStep` with that text. `HowToStep` is also the default type of an array.
     *
     * @param array<string, mixed>|array<int, string|array<string, mixed>|JsonLdBuilderInterface> $instructions a list, or one node
     * @throws SeoInvalidArgumentException When an item is not text, an array, or a builder, or a list inside an item holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setRecipeInstructions(array $instructions): static
    {
        return $this->set('recipeInstructions', array_map($this->normalizeInstruction(...), $this->requireItems($instructions, 'recipeInstructions')));
    }
    /**
     * Adds one instruction. Text becomes a `HowToStep` with that text. `HowToStep` is also the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $instruction
     * @throws SeoInvalidArgumentException When a list in the step holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function addRecipeInstruction(string|array|JsonLdBuilderInterface $instruction): static
    {
        return $this->appendValue('recipeInstructions', $this->normalizeInstruction($instruction));
    }
    /**
     * `NutritionInformation` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $nutrition
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setNutrition(array|JsonLdBuilderInterface $nutrition): static
    {
        return $this->set('nutrition', $this->normalizeTypedValues($nutrition, 'NutritionInformation'));
    }
    /**
     * `AggregateRating` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /**
     * `Review` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }

    /** Separate the keywords with commas. */
    public function setKeywords(string $keywords): static
    {
        return $this->set('keywords', $keywords);
    }

    /**
     * `VideoObject` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $video
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setVideo(array|JsonLdBuilderInterface $video): static
    {
        return $this->set('video', $this->normalizeTypedValues($video, 'VideoObject'));
    }

    /**
     * @param string|array<string, mixed>|JsonLdBuilderInterface $instruction
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    private function normalizeInstruction(string|array|JsonLdBuilderInterface $instruction): array|JsonLdBuilderInterface
    {
        if (is_string($instruction)) {
            return ['@type' => 'HowToStep', 'text' => $instruction];
        }
        return $this->typeStep($instruction);
    }
}
