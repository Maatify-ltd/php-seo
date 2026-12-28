<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\DTO;

/** What to answer for a request. Check the status: `shouldRedirect` is also true for 410, which has no target. */
final readonly class RedirectDecisionDTO implements \JsonSerializable
{
    public function __construct(
        public bool $shouldRedirect,
        public ?int $httpStatus,
        public ?string $targetEntityType,
        public ?string $targetEntityId,
        public ?string $targetUrl,
        public ?RedirectDTO $redirect,
    ) {}

    /** No redirect fits the request, so your application shows its page or answers 404. */
    public static function noRedirect(): self
    {
        return new self(false, null, null, null, null, null);
    }

    /** The page is gone: answer with status 410. There is no target. */
    public static function gone(RedirectDTO $redirect): self
    {
        return new self(true, 410, null, null, null, $redirect);
    }

    /** A move with status 301. The target URL is null when no URL generator is configured, or it has no URL for the target. */
    public static function permanent(RedirectDTO $redirect, ?string $targetUrl): self
    {
        return new self(true, 301, $redirect->targetEntityType, $redirect->targetEntityId, $targetUrl, $redirect);
    }

    /** Keeps the status of the record, so pass a record with 302 or 307. */
    public static function temporary(RedirectDTO $redirect, ?string $targetUrl): self
    {
        return new self(true, $redirect->httpStatus, $redirect->targetEntityType, $redirect->targetEntityId, $targetUrl, $redirect);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'should_redirect' => $this->shouldRedirect,
            'http_status' => $this->httpStatus,
            'target_entity_type' => $this->targetEntityType,
            'target_entity_id' => $this->targetEntityId,
            'target_url' => $this->targetUrl,
            'redirect' => $this->redirect?->jsonSerialize(),
        ];
    }
}
