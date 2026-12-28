<?php

declare(strict_types=1);
function phpstanRuntimeInstanceOfPhase13CArticleJsonLdBuilderTest(mixed $value, string $class): bool
{
    return $value instanceof $class;
}


require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\JsonLd\Builder\JsonLdBuilderInterface;
use Maatify\Seo\JsonLd\Builder\ArticleJsonLdBuilder;
use Maatify\Seo\Page\Factory\ContentSeoPresetFactory;
use Maatify\Seo\Validation\DTO\SeoValidationIssueDTO;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function assertSameValue13C(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

function assertTrueValue13C(string $label, bool $actual): void
{
    if (!$actual) {
        fwrite(STDERR, "Assertion failed: {$label}\n");
        exit(1);
    }
}

$builder = new ArticleJsonLdBuilder();
assertTrueValue13C('article builder implements builder interface', phpstanRuntimeInstanceOfPhase13CArticleJsonLdBuilderTest($builder, JsonLdBuilderInterface::class));
assertSameValue13C('article builder seeds schema.org article defaults', [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
], $builder->toArray());
assertSameValue13C('setHeadline is fluent', $builder, $builder->setHeadline('Maatify Demo Article'));

$schema = $builder
    ->setDescription('A demo article for JSON-LD output.')
    ->setUrl('https://example.com/article/demo')
    ->setImage([
        'https://example.com/images/article-front.jpg',
        'https://example.com/images/article-side.jpg',
    ])
    ->setAuthor('Jane Doe')
    ->setPublisher('Maatify Organization')
    ->setDatePublished('2023-07-03T08:00:00+00:00')
    ->setDateModified('2023-07-03T10:00:00+00:00')
    ->setMainEntityOfPage('https://example.com/article/demo')
    ->setArticleSection('Technology')
    ->setKeywords(['SEO', 'JSON-LD', 'PHP'])
    ->toArray();

assertSameValue13C('full article schema', [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => 'Maatify Demo Article',
    'description' => 'A demo article for JSON-LD output.',
    'url' => 'https://example.com/article/demo',
    'image' => [
        'https://example.com/images/article-front.jpg',
        'https://example.com/images/article-side.jpg',
    ],
    'author' => [
        '@type' => 'Person',
        'name' => 'Jane Doe',
    ],
    'publisher' => [
        '@type' => 'Organization',
        'name' => 'Maatify Organization',
    ],
    'datePublished' => '2023-07-03T08:00:00+00:00',
    'dateModified' => '2023-07-03T10:00:00+00:00',
    'mainEntityOfPage' => [
        '@type' => 'WebPage',
        '@id' => 'https://example.com/article/demo',
    ],
    'articleSection' => 'Technology',
    'keywords' => ['SEO', 'JSON-LD', 'PHP'],
], $schema);

assertSameValue13C('single image remains a string', 'https://example.com/image.jpg', (new ArticleJsonLdBuilder())->setImage('https://example.com/image.jpg')->get('image'));
assertSameValue13C('asBlogPosting works', 'BlogPosting', (new ArticleJsonLdBuilder())->asBlogPosting()->get('@type'));
assertSameValue13C('asNewsArticle works', 'NewsArticle', (new ArticleJsonLdBuilder())->asNewsArticle()->get('@type'));
assertSameValue13C('asArticle works', 'Article', (new ArticleJsonLdBuilder())->asNewsArticle()->asArticle()->get('@type'));

assertSameValue13C('static article factory', 'Article', ArticleJsonLdBuilder::article()->get('@type'));
assertSameValue13C('static blogPosting factory', 'BlogPosting', ArticleJsonLdBuilder::blogPosting()->get('@type'));
assertSameValue13C('static newsArticle factory', 'NewsArticle', ArticleJsonLdBuilder::newsArticle()->get('@type'));

// An author or a publisher without a type gets the usual one, alone and in a list.
$people = (new ArticleJsonLdBuilder())
    ->setAuthor([['name' => 'Jane'], 'Joe', ['@type' => 'Organization', 'name' => 'Desk'], ['@id' => '#mary']])
    ->setPublisher(['name' => 'Daily', 'logo' => 'https://example.com/logo.png'])
    ->toArray();
assertSameValue13C('authors get a type', [['name' => 'Jane', '@type' => 'Person'], ['@type' => 'Person', 'name' => 'Joe'], ['@type' => 'Organization', 'name' => 'Desk'], ['@id' => '#mary']], $people['author']);
assertSameValue13C('a publisher gets a type', ['name' => 'Daily', 'logo' => 'https://example.com/logo.png', '@type' => 'Organization'], $people['publisher']);
assertSameValue13C('a page of the article gets a type', ['@id' => 'https://example.com/a', 'name' => 'A', '@type' => 'WebPage'], (new ArticleJsonLdBuilder())->setMainEntityOfPage(['@id' => 'https://example.com/a', 'name' => 'A'])->get('mainEntityOfPage'));
$news = ContentSeoPresetFactory::newsArticle('News', 'About', ['author' => 'Jane', 'publisher' => ['name' => 'Daily'], 'datePublished' => '2026-07-04']);
assertSameValue13C('a preset with a publisher array is valid', [], array_values(array_filter(SeoMetaValidator::validate(['schemas' => $news->schemas])->issues, static fn(SeoValidationIssueDTO $issue): bool => str_starts_with((string) $issue->field, 'jsonLd'))));

echo "Phase 13C article JSON-LD builder tests passed.\n";
