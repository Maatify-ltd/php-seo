<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\WebPageJsonLdBuilder;

/*
 * The parts of an article or a page that a voice assistant can read aloud.
 */

function speakableAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

$node = static fn(string $key, mixed $value): array => ['@type' => 'SpeakableSpecification', $key => $value];
foreach ([new ArticleJsonLdBuilder(), new WebPageJsonLdBuilder()] as $builder) {
    speakableAssertSame('one selector', $node('cssSelector', '.headline'), $builder->setSpeakable('.headline')->toArray()['speakable'] ?? null);
    speakableAssertSame('several selectors', [$node('cssSelector', '.headline'), $node('cssSelector', '.summary')], $builder->setSpeakable(['.headline', '.summary'])->toArray()['speakable'] ?? null);
    speakableAssertSame('a list of XPaths', $node('xPath', ['/html/head/title']), $builder->setSpeakable(['@type' => 'SpeakableSpecification', 'xPath' => ['/html/head/title']])->toArray()['speakable'] ?? null);
    speakableAssertSame('an array without a type', 'SpeakableSpecification', ((array) ($builder->setSpeakable(['cssSelector' => ['.headline']])->toArray()['speakable'] ?? []))['@type'] ?? null);
}

echo "JSON-LD speakable tests passed\n";
