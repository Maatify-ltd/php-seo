<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** The address of a sitemap file. The validator compares the listed pages with it. */
final readonly class SitemapValidationLocationDTO implements \JsonSerializable
{
    /**
     * @param ?int $port null means the default port of the scheme
     * @param string $path the path of the sitemap file itself, such as `/shop/sitemap.xml`
     * @throws SeoInvalidArgumentException When the scheme or host is empty, the port is not positive, or the path does not start with `/`.
     */
    public function __construct(
        public string $scheme,
        public string $host,
        public ?int $port,
        public string $path,
    ) {
        if ($this->scheme === '') {
            throw SeoInvalidArgumentException::emptyField('scheme');
        }

        if ($this->host === '') {
            throw SeoInvalidArgumentException::emptyField('host');
        }

        if ($this->port !== null && $this->port <= 0) {
            throw SeoInvalidArgumentException::invalidValue('port', 'Expected null or a positive integer.');
        }

        if (!str_starts_with($this->path, '/')) {
            throw SeoInvalidArgumentException::invalidValue('path', 'Expected a path beginning with /.');
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'scheme' => $this->scheme,
            'host' => $this->host,
            'port' => $this->port,
            'path' => $this->path,
        ];
    }
}
