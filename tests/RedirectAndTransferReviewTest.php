<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\Exception\SeoConfigurationException;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Metadata\Command\GenerateMetaTagsCommand;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\UpdateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Repository\Pdo\PdoAdminRedirectListRepository;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Command\CreateSeoOverrideCommand as CreateAdminSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Repository\Pdo\PdoAdminSeoOverrideListRepository;
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;

function transferAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("Assertion failed: {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

/** @param class-string<Throwable> $class */
function transferAssertThrows(string $label, string $class, string $message, callable $call): void
{
    try {
        $call();
    } catch (Throwable $exception) {
        transferAssertSame($label, [true, true], [$exception instanceof $class, str_contains($exception->getMessage(), $message)]);

        return;
    }

    throw new RuntimeException("Assertion failed: {$label} should throw.");
}

$pdo = new PDO('sqlite::memory:');
$pdo->exec('CREATE TABLE maa_seo_redirects (id INTEGER PRIMARY KEY AUTOINCREMENT, entity_type TEXT, language_id INTEGER, requested_slug TEXT, target_entity_type TEXT, target_entity_id TEXT, http_status INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT)');
$repository = new PdoRedirectRepository($pdo);
$repository->create(new CreateRedirectCommand('page', 1, '/old', 'page', '7'));

// A target without a page, and values that only a visitor sends.
$generator = new class implements HostUrlGeneratorInterface {
    public string $url = '';

    public function generateEntityUrl(string $entityType, string $entityId, int $languageId, ?string $slug): string
    {
        return $this->url;
    }
};
$manager = new RedirectManagerService(new RedirectQueryService($repository), null, $generator);
foreach (['' => null, " \u{A0}" => null, ' https://example.com/new ' => 'https://example.com/new'] as $url => $expected) {
    $generator->url = $url;
    $decision = $manager->resolve(new ResolveRedirectCommand('page', 1, '/old'));
    transferAssertSame("target URL [{$url}]", [301, $expected], [$decision->httpStatus, $decision->targetUrl]);
}
foreach (['/new', 'ftp://example.com/new'] as $url) {
    $generator->url = $url;
    transferAssertThrows("target URL [{$url}]", SeoInvalidArgumentException::class, 'generateEntityUrl', static fn() => $manager->resolve(new ResolveRedirectCommand('page', 1, '/old')));
}
$generator->url = "\u{A0}https://example.com/new\u{A0}";
transferAssertSame('spaces around the target URL', 'https://example.com/new', $manager->resolve(new ResolveRedirectCommand('page', 1, '/old'))->targetUrl);
foreach (['entityType' => ["\u{A0}", '/a', 'page', '7'], 'requestedSlug' => ['page', "\u{A0}", 'page', '7'], 'targetEntityType' => ['page', '/a', "\u{A0}", '7'], 'targetEntityId' => ['page', '/a', 'page', "\u{A0}"]] as $field => [$type, $slug, $targetType, $targetId]) {
    transferAssertThrows("blank {$field}", SeoInvalidArgumentException::class, $field, static fn() => new CreateRedirectCommand($type, 1, $slug, $targetType, $targetId));
}

$blank = "\u{A0}";
foreach ([
    ['targetEntityType', static fn() => new UpdateRedirectCommand(1, $blank, '7', 301)],
    ['targetEntityId', static fn() => new UpdateRedirectCommand(1, 'page', $blank, 301)],
    ['entityType', static fn() => new ResolveRedirectCommand($blank, 1, '/a')],
    ['entityType', static fn() => new CreateAdminRedirectCommand($blank, 1, '/a', 'page', '7')],
    ['requestedSlug', static fn() => new CreateAdminRedirectCommand('page', 1, $blank, 'page', '7')],
    ['targetEntityType', static fn() => new CreateAdminRedirectCommand('page', 1, '/a', $blank, '7')],
    ['targetEntityId', static fn() => new CreateAdminRedirectCommand('page', 1, '/a', 'page', $blank)],
    ['targetEntityType', static fn() => new UpdateAdminRedirectCommand(1, $blank, '7', 301)],
    ['targetEntityId', static fn() => new UpdateAdminRedirectCommand(1, 'page', $blank, 301)],
    ['entityType', static fn() => new CreateSeoOverrideCommand($blank, '7', 1, 'T', null)],
    ['entityId', static fn() => new CreateSeoOverrideCommand('page', $blank, 1, 'T', null)],
    ['entityType', static fn() => new CreateAdminSeoOverrideCommand($blank, '7', 1, 'T', null)],
    ['entityId', static fn() => new CreateAdminSeoOverrideCommand('page', $blank, 1, 'T', null)],
    ['entityType', static fn() => new GenerateMetaTagsCommand($blank, '7', 1, 'T', null)],
    ['entityId', static fn() => new GenerateMetaTagsCommand('page', $blank, 1, 'T', null)],
    ['slug', static fn() => new GenerateMetaTagsCommand('page', '7', 1, 'T', null, $blank)],
    ['entityType', static fn() => new RenderSeoPageCommand($blank, '7', 1, 'T', null)],
    ['entityId', static fn() => new RenderSeoPageCommand('page', $blank, 1, 'T', null)],
    ['slug', static fn() => new RenderSeoPageCommand('page', '7', 1, 'T', null, $blank)],
] as $index => [$field, $call]) {
    transferAssertThrows("blank {$field} of command {$index}", SeoInvalidArgumentException::class, "[{$field}]", $call);
}

// MySQL cannot compare such a text, so the lookup must not reach the table, even when a record is there.
$insert = $pdo->prepare("INSERT INTO maa_seo_redirects (entity_type, language_id, requested_slug, target_entity_type, target_entity_id, http_status) VALUES ('page', 1, ?, 'page', '7', 301)");
foreach (["\xFF", str_repeat('a', 256)] as $slug) {
    $insert->execute([$slug]);
}
foreach (['', ' ', "\xFF", str_repeat('a', 256)] as $slug) {
    transferAssertSame('no redirect for ' . bin2hex(substr($slug, 0, 4)), [false, false], [
        $manager->resolve(new ResolveRedirectCommand('page', 1, $slug))->shouldRedirect,
        $manager->resolve(new ResolveRedirectCommand('page', 1, 'x', $slug))->shouldRedirect,
    ]);
    transferAssertSame('the path is still read', true, $manager->resolve(new ResolveRedirectCommand('page', 1, $slug, '/old'))->shouldRedirect);
}

// Column names in upper case.
$upper = new PDO('sqlite::memory:', options: [PDO::ATTR_CASE => PDO::CASE_UPPER]);
foreach ([PdoRedirectRepository::class, PdoSeoOverrideRepository::class] as $class) {
    transferAssertThrows($class, SeoConfigurationException::class, 'PDO::CASE_UPPER', static fn() => new $class($upper));
}

// NULL as an empty text would show every record as deleted.
$nullsAsText = new PDO('sqlite::memory:', options: [PDO::ATTR_ORACLE_NULLS => PDO::NULL_TO_STRING]);
foreach ([PdoRedirectRepository::class, PdoSeoOverrideRepository::class, PdoAdminRedirectListRepository::class, PdoAdminSeoOverrideListRepository::class] as $class) {
    transferAssertThrows($class, SeoConfigurationException::class, 'PDO::NULL_TO_STRING', static fn() => new $class($nullsAsText));
}
new PdoRedirectRepository(new PDO('sqlite::memory:', options: [PDO::ATTR_ORACLE_NULLS => PDO::NULL_EMPTY_STRING]));

// An export that the import accepts.
$exporter = new SeoMetadataExporter();
$importer = new SeoMetadataImporter();
$override = ['id' => '5', 'entity_type' => 'page', 'entity_id' => 42, 'language_id' => '1', 'meta_title' => 'T', 'meta_description' => null, 'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00', 'deleted_at' => null];
$redirect = ['entity_type' => 'page', 'language_id' => '1', 'requested_slug' => '/a', 'target_entity_type' => 'page', 'target_entity_id' => 42, 'http_status' => '301'];
$export = $exporter->export([$override], [$redirect]);
$data = $export->toArray()['data'];
transferAssertSame('converted values', [5, '42', 1, '42', 1, 301], [
    $data['seo_overrides'][0]['id'], $data['seo_overrides'][0]['entity_id'], $data['seo_overrides'][0]['language_id'],
    $data['redirects'][0]['target_entity_id'], $data['redirects'][0]['language_id'], $data['redirects'][0]['http_status'],
]);
$json = $exporter->toJson($export);
transferAssertSame('byte order mark', [2, 2], [$importer->importJson($json, true)->created, $importer->importJson("\u{FEFF}" . $json, true)->created]);

foreach ([
    'unknown key' => ['title', [['title' => 'T'] + $override], []],
    'missing ID' => ['seo_overrides[0].entity_id', [['entity_id' => null] + $override], []],
    'language in words' => ['seo_overrides[0].language_id', [['language_id' => 'en'] + $override], []],
    'long title' => ['seo_overrides[1]', [$override, ['meta_title' => str_repeat('a', 256)] + $override], []],
    'status' => ['redirects[0]', [], [['http_status' => 308] + $redirect]],
    'IDs of all wrong rows' => ['(id 8) ', [], [$redirect, ['id' => '8', 'http_status' => 308] + $redirect, ['id' => 9, 'target_entity_id' => null] + $redirect]],
    'last wrong row' => ['(id 9)', [], [$redirect, ['id' => '8', 'http_status' => 308] + $redirect, ['id' => 9, 'target_entity_id' => null] + $redirect]],
    'ID of a wrong override' => ['entity_id must be a non-empty string. (id 7)', [['id' => 7, 'entity_id' => "\u{A0}"] + $override], [['id' => 99] + $redirect]],
    'many problems' => [' And 5 more.', [], array_fill(0, 25, ['http_status' => 308] + $redirect)],
] as $label => [$message, $overrides, $redirects]) {
    transferAssertThrows($label, SeoInvalidArgumentException::class, $message, static fn() => $exporter->export($overrides, $redirects));
}

echo "Redirect and transfer review tests passed\n";
