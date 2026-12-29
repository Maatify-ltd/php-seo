<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\Factory\SeoBindings;
use Maatify\Seo\Page\Command\RenderSeoPageCommand;
use Maatify\Seo\Page\Mapper\SeoHeadHtmlRenderer;
use Maatify\Seo\Page\Service\SeoPageRenderService;
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Criteria\AdminRedirectListCriteria;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectCommandService;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectListService;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\SeoOverride\Management\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Service\AdminSeoOverrideCommandService;

$dsn = getenv('MAATIFY_SEO_TEST_DB_DSN');
$user = getenv('MAATIFY_SEO_TEST_DB_USER');
$password = getenv('MAATIFY_SEO_TEST_DB_PASSWORD');
if (
    !is_string($dsn)
    || trim($dsn) === ''
    || !is_string($user)
    || trim($user) === ''
    || !is_string($password)
    || trim($password) === ''
) {
    fwrite(STDOUT, "Skipped: provide the dedicated MySQL test database settings, and install the two tables of schema/ first.\n");
    return;
}

if (!str_starts_with($dsn, 'mysql:')
    || !preg_match('/(?:^|[;:])host=(?:127\.0\.0\.1|localhost)(?:;|$)/', $dsn)
    || !preg_match('/(?:^|;)dbname=[A-Za-z0-9_]+_test(?:;|$)/', $dsn)
    || !preg_match('/(?:^|;)charset=utf8mb4(?:;|$)/', $dsn)
) {
    throw new RuntimeException('This example requires a local MySQL test database using utf8mb4.');
}

$pdo = new PDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// The package has one factory for each service, in the order in which they need each other. Give the same factories to your container.
$services = [
    PDO::class => $pdo,
    HostUrlGeneratorInterface::class => new class implements HostUrlGeneratorInterface {
        public function generateEntityUrl(string $entityType, string $entityId, int $languageId, ?string $slug): string
        {
            // The URL holds the ID, so a redirect, which has no slug, leads to the same URL as the page.
            return 'https://example.com/' . rawurlencode($entityType) . '/' . rawurlencode($entityId);
        }
    },
];
foreach (SeoBindings::all() as $id => $factory) {
    $services[$id] = $factory($services);
}

$overrides = $services[AdminSeoOverrideCommandService::class];
$redirects = $services[AdminRedirectCommandService::class];
$redirectList = $services[AdminRedirectListService::class];
$redirectManager = $services[RedirectManagerService::class];
$pages = $services[SeoPageRenderService::class];
assert($overrides instanceof AdminSeoOverrideCommandService);
assert($redirects instanceof AdminRedirectCommandService);
assert($redirectList instanceof AdminRedirectListService);
assert($redirectManager instanceof RedirectManagerService);
assert($pages instanceof SeoPageRenderService);

// A name of its own for each run, so that it meets no record of yours.
$articleId = 'demo-' . bin2hex(random_bytes(6));
$oldPath = '/old-' . $articleId;
$overrideId = null;
$redirectId = null;
try {
    // Your team writes a title for search results. It replaces the default title of the page.
    $overrideId = $overrides->create(new CreateSeoOverrideCommand(
        entityType: 'article',
        entityId: $articleId,
        languageId: 1,
        metaTitle: 'The Title of Your Team',
        metaDescription: null,
    ));
    $page = $pages->render(new RenderSeoPageCommand(
        entityType: 'article',
        entityId: $articleId,
        languageId: 1,
        defaultTitle: 'The Default Title',
        defaultDescription: 'The default description.',
    ));
    echo (new SeoHeadHtmlRenderer())->renderPayload($page) . "\n\n";

    // The URL of the article changes, so the old one redirects to it.
    $redirectId = $redirects->create(new CreateAdminRedirectCommand(
        entityType: 'article',
        languageId: 1,
        requestedSlug: $oldPath,
        targetEntityType: 'article',
        targetEntityId: $articleId,
    ));
    $decision = $redirectManager->resolve(new ResolveRedirectCommand('article', 1, $oldPath));
    echo "{$decision->httpStatus} to {$decision->targetUrl}\n\n";

    // The list of an admin page.
    foreach ($redirectList->list(new AdminRedirectListCriteria(search: $oldPath))->items as $redirect) {
        echo "{$redirect->requestedSlug} goes to {$redirect->targetEntityType} {$redirect->targetEntityId}\n";
    }
} finally {
    // An example leaves nothing behind.
    try {
        if ($overrideId !== null) {
            $overrides->hardDelete($overrideId);
        }
    } finally {
        if ($redirectId !== null) {
            $redirects->hardDelete($redirectId);
        }
    }
}
