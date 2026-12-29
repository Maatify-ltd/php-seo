<?php

declare(strict_types=1);

namespace Maatify\Seo\Contract;

/** Builds the URLs of your entities. Implement it so that the package can fill canonical and redirect target URLs. */
interface HostUrlGeneratorInterface
{
    /**
     * Returns the full URL of the page of the entity in this language.
     * MetaGeneratorService and RedirectManagerService throw for a URL that is not a valid absolute HTTP or HTTPS URL, such as
     * one with a space.
     * A blank text means that the entity has no page. RedirectManagerService then returns a decision without a target URL.
     *
     * @param string|null $slug the slug of the page. Null for the target of a redirect, and for a canonical URL when the command has no slug.
     */
    public function generateEntityUrl(string $entityType, string $entityId, int $languageId, ?string $slug): string;
}
