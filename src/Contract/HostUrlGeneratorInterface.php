<?php

declare(strict_types=1);

namespace Maatify\Seo\Contract;

/** Builds the URLs of your entities. Implement it so that the package can fill canonical and redirect target URLs. */
interface HostUrlGeneratorInterface
{
    public function generateEntityUrl(string $entityType, string $entityId, int $languageId, ?string $slug): string;
    public function generateHomeUrl(int $languageId): string;
}
