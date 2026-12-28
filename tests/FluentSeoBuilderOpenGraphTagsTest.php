<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Metadata\DTO\SocialDefaultsDTO;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\ValueObject\SocialImage;

/* FluentSeoBuilder writes the image size, and the Open Graph tags that have no method of their own. */

function openGraphTagsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function openGraphTagsAssertRefused(string $label, string $text, callable $callback): void
{
    try {
        $callback();
    } catch (SeoInvalidArgumentException $exception) {
        openGraphTagsAssertSame($label, true, str_contains($exception->getMessage(), $text));

        return;
    }
    openGraphTagsAssertSame($label, 'an exception', 'none');
}

$image = 'https://example.com/a.jpg';
$page = static fn(): FluentSeoBuilder => (new FluentSeoBuilder())->title('Mug')->withoutSocialDefaults();

openGraphTagsAssertSame(
    'size and extra tags',
    '<meta property="og:image" content="https://example.com/a.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="A mug">
<meta property="og:image" content="https://example.com/b.jpg">
<meta property="product:brand" content="A &amp; B">
<meta property="og:brand" content="A &amp; B">
<meta property="fb:app_id" content="123">',
    $page()->openGraphImage($image, 1200, 630)->openGraphImageAlt('A mug')
        ->openGraphTags((new OpenGraphBuilder())->addImage('https://example.com/b.jpg')->setProductBrand('A & B')->setFacebookAppId('123'))
        ->renderDto()->openGraphHtml,
);
openGraphTagsAssertSame('a new image drops the old size', '<meta property="og:image" content="https://example.com/a.jpg">', $page()->openGraphImage('https://example.com/b.jpg', 1200, 630)->openGraphImage($image)->renderDto()->openGraphHtml);
openGraphTagsAssertSame('a size without an image', '', $page()->openGraphImage(null, 1200, 630)->renderDto()->openGraphHtml);
openGraphTagsAssertSame(
    'a second call replaces the tags',
    '<meta property="fb:app_id" content="2">',
    $page()->openGraphTags((new OpenGraphBuilder())->setProductBrand('A'))->openGraphTags((new OpenGraphBuilder())->setFacebookAppId('2'))->renderDto()->openGraphHtml,
);

$sameImage = (new OpenGraphBuilder())->addImage((new SocialImage($image))->setWidth(5)->setAlt('same'))->addImage((new SocialImage('https://example.com/b.jpg'))->setWidth(7));
$expected = '<meta property="og:image" content="https://example.com/a.jpg">
<meta property="og:image" content="https://example.com/b.jpg">
<meta property="og:image:width" content="7">';
openGraphTagsAssertSame('the main image is written once', $expected, $page()->openGraphImage($image)->openGraphTags($sameImage)->renderDto()->openGraphHtml);
openGraphTagsAssertSame('the main image is written once, in the other order', $expected, $page()->openGraphTags($sameImage)->openGraphImage($image)->renderDto()->openGraphHtml);
openGraphTagsAssertSame('a blank tag is left out', [], $page()->openGraphTags((new OpenGraphBuilder())->setFacebookAppId(' '))->buildMetaTags()->openGraphTags);
openGraphTagsAssertRefused('blank video', '[og:video] is empty', static fn() => $page()->openGraphTags((new OpenGraphBuilder())->addVideo(' ')));
openGraphTagsAssertRefused('blank audio', '[og:audio] is empty', static fn() => $page()->openGraphTags((new OpenGraphBuilder())->addAudio(' ')));
openGraphTagsAssertRefused('blank image', '[og:image] is empty', static fn() => $page()->openGraphImage($image)->openGraphTags((new OpenGraphBuilder())->addImage((new SocialImage(' '))->setWidth(5))));

$tagsWithMethod = [
    'og:title' => (new OpenGraphBuilder())->setTitle('A'),
    'og:description' => (new OpenGraphBuilder())->setDescription('A'),
    'og:type' => (new OpenGraphBuilder())->setType('article'),
    'og:url' => (new OpenGraphBuilder())->setUrl($image),
    'og:site_name' => (new OpenGraphBuilder())->setSiteName('A'),
    'og:locale' => (new OpenGraphBuilder())->setLocale('ar_EG'),
];
foreach ($tagsWithMethod as $name => $tags) {
    openGraphTagsAssertRefused("{$name} has a method", "[{$name}]", static fn() => $page()->openGraphTags($tags));
}
openGraphTagsAssertRefused('width of zero', 'width', static fn() => $page()->openGraphImage($image, 0, 630));
openGraphTagsAssertRefused('negative height', 'height', static fn() => $page()->openGraphImage($image, 1200, -1));
openGraphTagsAssertRefused('social default size', 'imageWidth', static fn() => new SocialDefaultsDTO(imageUrl: $image, imageWidth: 0));

echo "Fluent SEO builder Open Graph tags tests passed\n";
