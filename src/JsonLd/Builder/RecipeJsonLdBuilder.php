<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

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
    /** @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }
    /** @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $author */
    public function setAuthor(string|array|JsonLdBuilderInterface $author): static
    {
        return $this->set('author', $this->normalizeTypedValues($author, 'Person'));
    }
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    public function setPrepTime(string $prepTime): static
    {
        return $this->set('prepTime', $prepTime);
    }
    public function setCookTime(string $cookTime): static
    {
        return $this->set('cookTime', $cookTime);
    }
    public function setTotalTime(string $totalTime): static
    {
        return $this->set('totalTime', $totalTime);
    }
    /** @param string|int|float|array<int, string|int|float> $recipeYield the number of servings, or text such as `4 servings` */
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
    /** @param array<int, string> $ingredients */
    public function setRecipeIngredient(array $ingredients): static
    {
        return $this->set('recipeIngredient', $this->requireTexts(array_values($ingredients), 'recipeIngredient'));
    }
    public function addRecipeIngredient(string $ingredient): static
    {
        return $this->appendValue('recipeIngredient', $ingredient);
    }
    /** @param array<string, mixed>|array<int, string|array<string, mixed>|JsonLdBuilderInterface> $instructions a list, or one node */
    public function setRecipeInstructions(array $instructions): static
    {
        return $this->set('recipeInstructions', array_map($this->normalizeInstruction(...), $this->requireItems($instructions, 'recipeInstructions')));
    }
    /** @param string|array<string, mixed>|JsonLdBuilderInterface $instruction */
    public function addRecipeInstruction(string|array|JsonLdBuilderInterface $instruction): static
    {
        return $this->appendValue('recipeInstructions', $this->normalizeInstruction($instruction));
    }
    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $nutrition */
    public function setNutrition(array|JsonLdBuilderInterface $nutrition): static
    {
        return $this->set('nutrition', $this->normalizeTypedValues($nutrition, 'NutritionInformation'));
    }
    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $aggregateRating */
    public function setAggregateRating(array|JsonLdBuilderInterface $aggregateRating): static
    {
        return $this->set('aggregateRating', $this->normalizeTypedValues($aggregateRating, 'AggregateRating'));
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $review */
    public function setReview(array|JsonLdBuilderInterface $review): static
    {
        return $this->set('review', $this->normalizeTypedValues($review, 'Review'));
    }

    /** Separate the keywords with commas. */
    public function setKeywords(string $keywords): static
    {
        return $this->set('keywords', $keywords);
    }

    /** @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $video */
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
        return $this->defaultTypedValue($this->typeImage($instruction), 'HowToStep');
    }
}
