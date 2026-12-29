<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** Builds a HowTo: steps, tools, and supplies to complete a task. */
final class HowToJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'step' => [],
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
    /** A duration in ISO 8601 format, such as `PT30M`. The text is not checked. */
    public function setTotalTime(string $totalTime): static
    {
        return $this->set('totalTime', $totalTime);
    }
    /**
     * Text stays text. `MonetaryAmount` is the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $estimatedCost
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setEstimatedCost(string|array|JsonLdBuilderInterface $estimatedCost): static
    {
        return $this->set('estimatedCost', $this->typeNodesAndKeepText($estimatedCost, 'MonetaryAmount'));
    }
    /**
     * Adds one supply. Text becomes a `HowToSupply` with that name. `HowToSupply` is also the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $supply
     */
    public function addSupply(string|array|JsonLdBuilderInterface $supply): static
    {
        return $this->appendTypedValue('supply', $supply, 'HowToSupply');
    }
    /**
     * Adds one tool. Text becomes a `HowToTool` with that name. `HowToTool` is also the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $tool
     */
    public function addTool(string|array|JsonLdBuilderInterface $tool): static
    {
        return $this->appendTypedValue('tool', $tool, 'HowToTool');
    }

    /**
     * Adds one step. Null leaves a part out. `ImageObject` is the default type of an image array, and text is its URL.
     *
     * @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface|null $image
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function addStep(string $name, ?string $text = null, ?string $url = null, string|array|JsonLdBuilderInterface|null $image = null): static
    {
        $step = ['@type' => 'HowToStep', 'name' => $name];
        if ($text !== null) {
            $step['text'] = $text;
        }
        if ($url !== null) {
            $step['url'] = $url;
        }
        if ($image !== null) {
            $step['image'] = $this->typeNodesAndKeepText($image, 'ImageObject');
        }

        return $this->appendNormalized('step', $step, $this->normalizeStep(...));
    }

    /**
     * Replaces the steps. `HowToStep` is the default type of an array, and text stays text.
     *
     * @param array<string, mixed>|array<int, string|array<string, mixed>|JsonLdBuilderInterface> $steps a list, or one node
     * @throws SeoInvalidArgumentException When an item is not text, an array, or a builder, or a list inside an item holds null, a boolean, or an unsupported object.
     * @throws JsonLdBuildException When a value contains itself or has more than 512 levels.
     */
    public function setSteps(array $steps): static
    {
        $normalizedSteps = [];
        foreach ($this->requireItems($steps, 'step') as $step) {
            $normalizedSteps[] = $this->normalizeStep($step);
        }

        return $this->set('step', $normalizedSteps);
    }

    public function clearSteps(): static
    {
        return $this->set('step', []);
    }

    /** @param string|array<string, mixed>|JsonLdBuilderInterface $value */
    private function appendTypedValue(string $key, string|array|JsonLdBuilderInterface $value, string $type): static
    {
        return $this->appendValue($key, $this->normalizeTypedValue($value, $type, 'name'));
    }

    private function normalizeStep(mixed $step): mixed
    {
        if (!is_array($step)) {
            return $step;
        }

        /** @var array<string, mixed> $step */
        return $this->typeStep($step);
    }
}
