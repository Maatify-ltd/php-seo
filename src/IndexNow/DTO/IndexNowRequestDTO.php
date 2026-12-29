<?php

declare(strict_types=1);

namespace Maatify\Seo\IndexNow\DTO;

use Maatify\Seo\Common\Service\ListItems;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** One checked IndexNow request, ready to send. */
final readonly class IndexNowRequestDTO implements \JsonSerializable
{
    /**
     * @param list<string> $urls
     * @throws SeoInvalidArgumentException when a URL is not a text
     */
    public function __construct(
        public string $endpoint,
        public string $host,
        #[\SensitiveParameter]
        public string $key,
        public array $urls,
        #[\SensitiveParameter]
        public ?string $keyLocation = null,
    ) {
        ListItems::requireStrings($urls, 'urls');
    }

    /** @return array{host: string, key: string, keyLocation?: string, urlList: list<string>} */
    public function toRequestBody(): array
    {
        if ($this->keyLocation === null) {
            return ['host' => $this->host, 'key' => $this->key, 'urlList' => $this->urls];
        }

        return ['host' => $this->host, 'key' => $this->key, 'keyLocation' => $this->keyLocation, 'urlList' => $this->urls];
    }

    /**
     * Leaves out the key, also in the address of the key file and in the pages, so the result can go to a log.
     * toRequestBody() has it.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'endpoint' => $this->endpoint,
            'host' => $this->host,
            'urls' => array_map($this->withoutKey(...), $this->urls),
            'key_location' => $this->keyLocation === null ? null : $this->withoutKey($this->keyLocation),
        ];
    }

    /** A URL can hold each character of the key as it is, or percent-encoded. */
    private function withoutKey(string $url): string
    {
        $key = implode('', array_map(
            static fn(string $character): string => '(?:' . preg_quote($character, '/') . '|%(?i:' . bin2hex($character) . '))',
            str_split($this->key),
        ));

        return $key === '' ? $url : (string) preg_replace('/' . $key . '/', '[key]', $url);
    }
}
