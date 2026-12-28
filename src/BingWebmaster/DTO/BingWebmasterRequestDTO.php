<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\DTO;

/** One checked request, ready to send. */
final readonly class BingWebmasterRequestDTO implements \JsonSerializable
{
    /** @param string $method the name of the API method, such as `GetQueryStats` */
    public function __construct(
        public string $method,
        public string $siteUrl,
    ) {}

    /** Returns the address without the parameter `apikey`, which your transport adds unless it uses OAuth. */
    public function url(): string
    {
        return "https://ssl.bing.com/webmaster/api.svc/json/{$this->method}?siteUrl=" . rawurlencode($this->siteUrl);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'method' => $this->method,
            'site_url' => $this->siteUrl,
        ];
    }
}
