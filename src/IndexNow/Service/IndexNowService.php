<?php

declare(strict_types=1);

namespace Maatify\Seo\IndexNow\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Common\Service\HttpUrlNormalizer;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\IndexNow\Contract\IndexNowTransportInterface;
use Maatify\Seo\IndexNow\DTO\IndexNowRequestDTO;
use Maatify\Seo\IndexNow\DTO\IndexNowResultDTO;
use Maatify\Seo\IndexNow\Exception\IndexNowInvalidRequestException;
use Maatify\Seo\IndexNow\Exception\IndexNowTransportException;

/** Tells the search engines that support IndexNow, such as Bing, which pages are new, changed, or removed. */
final readonly class IndexNowService
{
    /** Shares a submission with every search engine that supports IndexNow. */
    public const DEFAULT_ENDPOINT = 'https://api.indexnow.org/indexnow';

    private const MAX_URLS = 10_000;

    public function __construct(
        private IndexNowTransportInterface $transport,
        private string $endpoint = self::DEFAULT_ENDPOINT,
    ) {}

    /**
     * Sends the pages in one request, and does not repeat it. The URLs are percent-encoded, and a repeated one is sent once.
     *
     * @param array<mixed> $urls from 1 to 10,000 pages of one host, as absolute HTTP or HTTPS URLs without a user name or password
     * @param string $key 8 to 128 letters, digits, or hyphens, also saved in the text file `{key}.txt` at the root of the site
     * @param ?string $keyLocation the URL of the key file when it is elsewhere; it covers only the pages in its folder
     *
     * @throws IndexNowInvalidRequestException when a value is wrong, so nothing was sent
     * @throws IndexNowTransportException when the search engine did not accept the request
     */
    public function submit(
        array $urls,
        #[\SensitiveParameter]
        string $key,
        #[\SensitiveParameter]
        ?string $keyLocation = null,
    ): IndexNowResultDTO {
        if ($urls === [] || count($urls) > self::MAX_URLS) {
            throw IndexNowInvalidRequestException::forField('urls', 'from 1 to 10000 URLs are required');
        }
        if (preg_match('/\A[A-Za-z0-9-]{8,128}\z/', $key) !== 1) {
            throw IndexNowInvalidRequestException::forField('key', '8 to 128 letters, digits, or hyphens are required');
        }

        $encodedUrls = [];
        foreach ($urls as $index => $url) {
            $encodedUrls[$index] = $this->encodedUrl($url, 'urls.' . $index);
        }
        $keyLocation = $keyLocation === null ? null : $this->encodedUrl($keyLocation, 'keyLocation');

        $host = strtolower(HttpUrlValidator::host($keyLocation ?? $encodedUrls[array_key_first($encodedUrls)]));
        $folder = $keyLocation === null ? '/' : $this->folder($keyLocation);
        foreach ($encodedUrls as $index => $url) {
            if (strtolower(HttpUrlValidator::host($url)) !== $host) {
                throw IndexNowInvalidRequestException::forField('urls.' . $index, "a page of the host {$host} is required");
            }
            if (!str_starts_with($this->path($url), $folder)) {
                throw IndexNowInvalidRequestException::forField('urls.' . $index, 'a page in the folder of the key file is required');
            }
        }

        $request = new IndexNowRequestDTO($this->endpoint, $host, $key, array_values(array_unique($encodedUrls)), $keyLocation);
        $httpStatus = $this->transport->submit($request);
        if ($httpStatus < 200 || $httpStatus >= 300) {
            throw IndexNowTransportException::forHttpStatus($httpStatus);
        }

        return new IndexNowResultDTO($httpStatus, count($request->urls), $httpStatus === 202);
    }

    /** Trims and percent-encodes a URL. A URL with a user name or password is refused, because the search engine would get them. */
    private function encodedUrl(
        #[\SensitiveParameter]
        mixed $url,
        string $field,
    ): string {
        if (!is_string($url)) {
            throw IndexNowInvalidRequestException::forField($field, 'an absolute HTTP or HTTPS URL is required');
        }

        // The credentials would go to the search engine.
        if (preg_match('~\A[^/?#]*//[^/?#]*@~', BlankText::trimUrl($url)) === 1) {
            throw IndexNowInvalidRequestException::forField($field, 'a URL without a user name or password is required');
        }

        try {
            return HttpUrlEncoder::toRfc3986(BlankText::trimUrl($url));
        } catch (SeoInvalidArgumentException) {
            throw IndexNowInvalidRequestException::forField($field, 'an absolute HTTP or HTTPS URL is required, with a non-ASCII host in its Punycode (xn--) form');
        }
    }

    private function folder(string $url): string
    {
        $path = $this->path($url);

        return substr($path, 0, (int) strrpos($path, '/') + 1);
    }

    private function path(string $url): string
    {
        return HttpUrlNormalizer::path((string) preg_replace('~\A[^:]+://[^/?#]*|[?#].*\z~s', '', $url));
    }
}
