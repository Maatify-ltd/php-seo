<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDTO;
use Maatify\Seo\Redirect\Repository\RedirectRepositoryInterface;
use Maatify\Seo\Redirect\Service\RedirectManagerService;
use Maatify\Seo\Redirect\Service\RedirectQueryService;

/*
 * A redirect that is stored under a slug is found when the request also gives its path.
 */

$repository = new class implements RedirectRepositoryInterface {
    /** @var array<string, string> the target of each requested value */
    public array $targets = [];

    /** @var list<string> */
    public array $lookups = [];

    public function findActiveByRequestedSlug(string $entityType, int $languageId, string $requestedSlug): ?RedirectDTO
    {
        $this->lookups[] = $requestedSlug;

        return isset($this->targets[$requestedSlug]) ? new RedirectDTO(1, $entityType, $languageId, $requestedSlug, $entityType, $this->targets[$requestedSlug], 301, '2026-01-01', null) : null;
    }
    public function create(CreateRedirectCommand $command): int
    {
        return 1;
    }
    public function update(UpdateRedirectCommand $command): bool
    {
        return false;
    }
    public function findById(int $id): ?RedirectDTO
    {
        return null;
    }
    public function findByEntity(string $entityType, ?int $languageId = null, bool $includeDeleted = false): array
    {
        return [];
    }
    public function softDelete(int $id): bool
    {
        return false;
    }
    public function hardDelete(int $id): bool
    {
        return false;
    }
};
$manager = new RedirectManagerService(new RedirectQueryService($repository));

/** @var list<array{string, array<string, string>, string, ?string, ?string, list<string>}> $cases label, stored, slug, path, target, lookups */
$cases = [
    ['a slug record with a path in the request', ['mug' => '1'], 'mug', '/products/mug', '1', ['/products/mug', 'mug']],
    ['a path record', ['/products/mug' => '2'], 'mug', '/products/mug', '2', ['/products/mug']],
    ['the path wins', ['mug' => '1', '/products/mug' => '2'], 'mug', '/products/mug', '2', ['/products/mug']],
    ['no path', ['mug' => '1'], ' mug ', null, '1', ['mug']],
    ['equal values are looked up once', [], '/mug', '/mug', null, ['/mug']],
    ['no record', [], 'mug', '/products/mug', null, ['/products/mug', 'mug']],
    ['the text 0 is a slug', ['0' => '3'], '0', '/0', '3', ['/0', '0']],
];
foreach ($cases as [$label, $targets, $slug, $path, $target, $lookups]) {
    $repository->targets = $targets;
    $repository->lookups = [];
    $decision = $manager->resolve(new ResolveRedirectCommand('product', 1, $slug, $path));
    if ([$decision->shouldRedirect, $decision->targetEntityId, $repository->lookups] !== [$target !== null, $target, $lookups]) {
        fwrite(STDERR, "Assertion failed: {$label}\n" . var_export([$decision->shouldRedirect, $decision->targetEntityId, $repository->lookups], true) . "\n");
        exit(1);
    }
}

echo "Redirect path and slug tests passed\n";
