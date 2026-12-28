<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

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
    /** @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }
    public function setTotalTime(string $totalTime): static
    {
        return $this->set('totalTime', $totalTime);
    }
    /** @param string|array<string, mixed>|JsonLdBuilderInterface $estimatedCost */
    public function setEstimatedCost(string|array|JsonLdBuilderInterface $estimatedCost): static
    {
        return $this->set('estimatedCost', $this->typeNodesAndKeepText($estimatedCost, 'MonetaryAmount'));
    }
    /** @param string|array<string, mixed>|JsonLdBuilderInterface $supply */
    public function addSupply(string|array|JsonLdBuilderInterface $supply): static
    {
        return $this->appendTypedValue('supply', $supply, 'HowToSupply');
    }
    /** @param string|array<string, mixed>|JsonLdBuilderInterface $tool */
    public function addTool(string|array|JsonLdBuilderInterface $tool): static
    {
        return $this->appendTypedValue('tool', $tool, 'HowToTool');
    }

    /** @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface|null $image */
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

    /** @param array<string, mixed>|array<int, array<string, mixed>|JsonLdBuilderInterface> $steps a list, or one node */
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
        return $this->defaultTypedValue($this->typeImage($step), 'HowToStep');
    }
}
