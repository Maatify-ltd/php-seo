<?php

declare(strict_types=1);

namespace Maatify\Seo\IndexNow\DTO;

/** An accepted submission. It does not mean that a search engine has read or indexed the pages. */
final readonly class IndexNowResultDTO implements \JsonSerializable
{
    /**
     * @param int $urlCount the URLs that were sent; a repeated URL counts once
     * @param bool $isKeyPending whether the search engine has yet to read your key file, which is usual for the first submission
     */
    public function __construct(
        public int $httpStatus,
        public int $urlCount,
        public bool $isKeyPending,
    ) {}

    /** @return array{http_status: int, url_count: int, is_key_pending: bool} */
    public function jsonSerialize(): array
    {
        return ['http_status' => $this->httpStatus, 'url_count' => $this->urlCount, 'is_key_pending' => $this->isKeyPending];
    }
}
