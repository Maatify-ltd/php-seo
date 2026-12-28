<?php

declare(strict_types=1);

namespace Maatify\Seo\IndexNow\DTO;

/** One checked IndexNow request, ready to send. */
final readonly class IndexNowRequestDTO implements \JsonSerializable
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

    /**
     * Leaves out the key, also in the address of the key file, so the result can go to a log. toRequestBody() has it.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'endpoint' => $this->endpoint,
            'host' => $this->host,
            'urls' => $this->urls,
            'key_location' => $this->keyLocation === null ? null : str_replace($this->key, '[key]', $this->keyLocation),
        ];
    }
}
