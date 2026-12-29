<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/in-memory-repositories.php';

use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\UpdateAdminRedirectCommand;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectCommandService;
use Maatify\Seo\Redirect\Management\Service\AdminRedirectQueryService;
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;
use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\Redirect\Service\RedirectCommandService;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;

final class ExampleHostUrlGenerator implements HostUrlGeneratorInterface
{
    public function generateEntityUrl(string $entityType, string $entityId, int $languageId, ?string $slug): string
    {
        $pathSegment = $slug ?? $entityId;
        return 'https://example.com/' . rawurlencode($entityType) . '/' . rawurlencode($pathSegment);
    }
}

$repository = new InMemoryRedirectRepository();
$commands = new RedirectCommandService($repository);
$queries = new RedirectQueryService($repository);
$adminCommands = new AdminRedirectCommandService($commands);
$adminQueries = new AdminRedirectQueryService($queries);

// The Host decides when its routing or entity changes warrant a redirect record.
$redirectId = $adminCommands->create(new CreateAdminRedirectCommand(
    entityType: 'product',
    languageId: 1,
    requestedSlug: '/products/old-widget',
    targetEntityType: 'product',
    targetEntityId: '42',
));

$adminCommands->update(new UpdateAdminRedirectCommand(
    id: $redirectId,
    targetEntityType: 'product',
    targetEntityId: '43',
    httpStatus: 301,
));

$redirectManager = new RedirectManagerService($queries, $commands, new ExampleHostUrlGenerator());
$decision = $redirectManager->resolve(new ResolveRedirectCommand(
    entityType: 'product',
    languageId: 1,
    requestedSlug: 'old-widget',
    requestedPath: '/products/old-widget',
));

$goneId = $adminCommands->createGoneRedirect(new CreateAdminRedirectCommand(
    entityType: 'product',
    languageId: 1,
    requestedSlug: '/products/discontinued-widget',
    targetEntityType: null,
    targetEntityId: null,
    httpStatus: 410,
));
$goneDecision = $redirectManager->resolve(new ResolveRedirectCommand(
    entityType: 'product',
    languageId: 1,
    requestedSlug: 'discontinued-widget',
    requestedPath: '/products/discontinued-widget',
));

echo json_encode([
    'redirect' => $adminQueries->getById($redirectId),
    'decision' => $decision,
    'gone_redirect' => $adminQueries->getById($goneId),
    'gone_decision' => $goneDecision,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
