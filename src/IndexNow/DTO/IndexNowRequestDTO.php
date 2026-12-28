<?php

declare(strict_types=1);

namespace Maatify\Seo\IndexNow\DTO;

/** One checked IndexNow request, ready to send. */
final readonly class IndexNowRequestDTO
{
    /** @param list<string> $urls */
    public function __construct(
        public string $endpoint,
        public string $host,
        public string $key,
        public array $urls,
        public ?string $keyLocation = null,
    ) {}

    /** @return array{host: string, key: string, keyLocation?: string, urlList: list<string>} */
    public function toRequestBody(): array
    {
        if ($this->keyLocation === null) {
            return ['host' => $this->host, 'key' => $this->key, 'urlList' => $this->urls];
        }

        return ['host' => $this->host, 'key' => $this->key, 'keyLocation' => $this->keyLocation, 'urlList' => $this->urls];
    }
}
