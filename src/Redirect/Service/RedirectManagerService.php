<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Contract\HostUrlGeneratorInterface;
use Maatify\Seo\Exception\SeoConfigurationException;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Exception\SeoNotFoundException;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\ResolveRedirectCommand;
use Maatify\Seo\Redirect\DTO\RedirectDecisionDTO;
use Maatify\Seo\Redirect\DTO\RedirectDTO;

/** Decides whether a requested slug redirects, and records new redirects. */
final readonly class RedirectManagerService
{
    /**
     * resolve() needs only the query service. The methods that record a redirect need $redirectCommandService. Without
     * $urlGenerator, a decision has the target entity but no target URL.
     */
    public function __construct(
        private RedirectQueryService $redirectQueryService,
        private ?RedirectCommandService $redirectCommandService = null,
        private ?HostUrlGeneratorInterface $urlGenerator = null,
    ) {}

    /**
     * Finds the redirect of the current request. The path wins, and the slug is tried when the path has no redirect. Your
     * application sends the status and the URL of the decision.
     *
     * @throws SeoInvalidArgumentException When your URL generator returns a text that is not an absolute HTTP or HTTPS URL.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When a stored row has a missing or wrong value.
     */
    public function resolve(ResolveRedirectCommand $command): RedirectDecisionDTO
    {
        $redirect = $this->findRedirect($command);
        if ($redirect === null) {
            return RedirectDecisionDTO::noRedirect();
        }

        if ($redirect->httpStatus === 410) {
            return RedirectDecisionDTO::gone($redirect);
        }

        $targetUrl = $this->generateTargetUrl($redirect);

        return in_array($redirect->httpStatus, [302, 307], true)
            ? RedirectDecisionDTO::temporary($redirect, $targetUrl)
            : RedirectDecisionDTO::permanent($redirect, $targetUrl);
    }

    /**
     * Saves a 301 to the page of an entity, and returns its ID.
     *
     * @throws SeoConfigurationException When the constructor got no RedirectCommandService.
     * @throws SeoInvalidArgumentException When a value is blank, too long, or not accepted.
     * @throws \Maatify\Seo\Exception\SeoCodeAlreadyExistsException When an active redirect has the same entity type, language, and slug.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When the database returns no valid ID for the new row.
     */
    public function recordPermanentRedirect(
        string $entityType,
        int $languageId,
        string $requestedSlug,
        string $targetEntityType,
        string $targetEntityId,
    ): int {
        if ($this->redirectCommandService === null) {
            throw SeoConfigurationException::missingDependency(RedirectCommandService::class);
        }

        return $this->redirectCommandService->create(new CreateRedirectCommand(
            $entityType,
            $languageId,
            $requestedSlug,
            $targetEntityType,
            $targetEntityId,
            301,
        ));
    }

    /**
     * Saves a temporary redirect to the page of an entity, and returns its ID.
     *
     * @param int $httpStatus 302, or 307 when the client must repeat the request with the same method.
     * @throws SeoConfigurationException When the constructor got no RedirectCommandService.
     * @throws SeoInvalidArgumentException When a value is blank, too long, or not accepted.
     * @throws \Maatify\Seo\Exception\SeoCodeAlreadyExistsException When an active redirect has the same entity type, language, and slug.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When the database returns no valid ID for the new row.
     */
    public function recordTemporaryRedirect(
        string $entityType,
        int $languageId,
        string $requestedSlug,
        string $targetEntityType,
        string $targetEntityId,
        int $httpStatus = 302,
    ): int {
        if (!in_array($httpStatus, [302, 307], true)) {
            throw SeoInvalidArgumentException::invalidHttpStatus($httpStatus, [302, 307]);
        }
        if ($this->redirectCommandService === null) {
            throw SeoConfigurationException::missingDependency(RedirectCommandService::class);
        }

        return $this->redirectCommandService->create(new CreateRedirectCommand(
            $entityType,
            $languageId,
            $requestedSlug,
            $targetEntityType,
            $targetEntityId,
            $httpStatus,
        ));
    }

    /**
     * Saves status 410 for a page that is gone and has no replacement, and returns its ID.
     *
     * @throws SeoConfigurationException When the constructor got no RedirectCommandService.
     * @throws SeoInvalidArgumentException When a value is blank, too long, or not accepted.
     * @throws \Maatify\Seo\Exception\SeoCodeAlreadyExistsException When an active redirect has the same entity type, language, and slug.
     * @throws \Maatify\Seo\Exception\SeoPersistenceException When the database returns no valid ID for the new row.
     */
    public function recordGoneRedirect(string $entityType, int $languageId, string $requestedSlug): int
    {
        if ($this->redirectCommandService === null) {
            throw SeoConfigurationException::missingDependency(RedirectCommandService::class);
        }

        return $this->redirectCommandService->create(new CreateRedirectCommand(
            $entityType,
            $languageId,
            $requestedSlug,
            null,
            null,
            410,
        ));
    }

    /**
     * Looks for the path first, and then for the slug. A value that no record can have is left out: a blank one, one that is
     * not UTF-8, or one with more than 255 characters.
     */
    private function findRedirect(ResolveRedirectCommand $command): ?RedirectDTO
    {
        // The values come from a visitor. No record has a blank slug, one that is not UTF-8, or one with more characters.
        $requested = array_filter(
            array_map($this->normalizeNullableString(...), [$command->requestedPath, $command->requestedSlug]),
            static fn(?string $value): bool => $value !== null && preg_match('/\A.{1,255}\z/su', $value) === 1,
        );
        foreach (array_unique($requested) as $value) {
            try {
                return $this->redirectQueryService->getActiveByRequestedSlug($command->entityType, $command->languageId, $value);
            } catch (SeoNotFoundException) {
                // Try the next value.
            }
        }

        return null;
    }

    private function generateTargetUrl(RedirectDTO $redirect): ?string
    {
        if ($this->urlGenerator === null || $redirect->targetEntityType === null || $redirect->targetEntityId === null) {
            return null;
        }

        $url = $this->urlGenerator->generateEntityUrl(
            $redirect->targetEntityType,
            $redirect->targetEntityId,
            $redirect->languageId,
            null,
        );
        $url = HttpUrlValidator::requireValidOrBlank($url, 'generateEntityUrl');

        return $url === '' ? null : $url;
    }

    private function normalizeNullableString(?string $value): ?string
    {
        return $value === null || BlankText::isBlank($value) ? null : trim($value);
    }
}
