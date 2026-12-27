<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoExceptionInterface;
use Maatify\Seo\JsonLd\Builder\WebPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;
use Maatify\Seo\JsonLd\Mapper\JsonLdScriptRenderer;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\Factory\SeoPagePresetFactory;

/*
 * Text that is not valid UTF-8 gives the same package exception on every way to write JSON-LD.
 */

$cut = substr('مرحبا', 0, 3);
$builder = (new WebPageJsonLdBuilder())->setName($cut);
$calls = [
    'toJson' => static fn() => $builder->toJson(),
    'script renderer' => static fn() => (new JsonLdScriptRenderer())->render($builder),
    'fluent builder' => static fn() => (new FluentSeoBuilder())->title('Page')->schema($builder)->render(),
    'preset' => static fn() => SeoPagePresetFactory::generic($cut),
];
$expected = 'JSON-LD schema encoding failed: a text is not valid UTF-8. To shorten a text, use mb_substr(), because substr() can cut a character in half.';
foreach ($calls as $label => $call) {
    $caught = null;
    try {
        $call();
    } catch (SeoExceptionInterface $exception) {
        $caught = $exception;
    }
    if (!$caught instanceof JsonLdBuildException || $caught->getMessage() !== $expected || !$caught->getPrevious() instanceof JsonException) {
        fwrite(STDERR, "Assertion failed: {$label}: " . ($caught === null ? 'nothing thrown' : $caught::class . ': ' . $caught->getMessage()) . "\n");
        exit(1);
    }
}

// Another cause keeps the message of PHP.
try {
    (new JsonLdScriptRenderer())->render(['@type' => 'Thing', 'value' => NAN]);
    $message = null;
} catch (JsonLdBuildException $exception) {
    $message = $exception->getMessage();
}
if ($message !== 'JSON-LD schema encoding failed: Inf and NaN cannot be JSON encoded') {
    fwrite(STDERR, 'Assertion failed: NAN: ' . var_export($message, true) . "\n");
    exit(1);
}

echo "JSON-LD text encoding tests passed\n";
