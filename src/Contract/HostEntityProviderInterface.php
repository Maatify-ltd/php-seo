<?php

declare(strict_types=1);

namespace Maatify\Seo\Contract;

/** Tells whether an entity was removed for good, and which entity replaces it. No service of the package calls it. */
interface HostEntityProviderInterface
{
    /**
     * Return true if entity was discontinued without replacement (410)
     */
    public function isPermanentlyDiscontinued(string $entityType, string $entityId): bool;

    public function getDiscontinuedReplacementId(string $entityType, string $entityId): ?string;
}
