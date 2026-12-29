<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Service;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlEncoder;
use Maatify\Seo\Common\Service\HttpUrlNormalizer;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\SearchConsole\Contract\SearchConsoleTransportInterface;
use Maatify\Seo\SearchConsole\Criteria\SearchConsoleInspectionCriteria;
use Maatify\Seo\SearchConsole\DTO\SearchConsoleInspectionResultDTO;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleInvalidRequestException;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleTransportException;
use Maatify\Seo\SearchConsole\Mapper\SearchConsoleResponseMapper;

/** Reads the Google index status of a page from Search Console through your transport. */
final readonly class SearchConsoleInspectionService
{
    public function __construct(
        private SearchConsoleTransportInterface $transport,
        private SearchConsoleResponseMapper $responseMapper,
    ) {}

    /**
     * Asks Google, through your transport, about one URL of a property. It sends one request and does not repeat it.
     *
     * @throws SearchConsoleInvalidRequestException Before the request, when a value is wrong or the URL is outside the
     *   property. The second check does not run for a URL-prefix property with a non-ASCII host.
     * @throws SearchConsoleTransportException When the status of the response is not 2xx.
     * @throws \Maatify\Seo\SearchConsole\Exception\SearchConsoleMalformedResponseException When the response has another shape.
     */
    public function inspect(SearchConsoleInspectionCriteria $request): SearchConsoleInspectionResultDTO
    {
        $request = $this->trimmedRequest($request);
        $this->validateRequest($request);
        $request = $this->encodedRequest($request);
        if (!$this->isUnderProperty($request->inspectionUrl, $request->siteUrl)) {
            throw SearchConsoleInvalidRequestException::forField('inspectionUrl', 'a URL under the siteUrl property is required');
        }

        $response = $this->transport->inspect($request);
        if ($response->httpStatus < 200 || $response->httpStatus >= 300) {
            throw SearchConsoleTransportException::forHttpStatus($response->httpStatus, $response->decodedBody);
        }

        return $this->responseMapper->map($response->decodedBody);
    }

    /** The transport gets the values that were validated. An unchanged request is passed as is. */
    private function trimmedRequest(SearchConsoleInspectionCriteria $request): SearchConsoleInspectionCriteria
    {
        $trimmed = new SearchConsoleInspectionCriteria(
            inspectionUrl: BlankText::trimUrl($request->inspectionUrl),
            siteUrl: BlankText::trimUrl($request->siteUrl),
            languageCode: $request->languageCode === null ? null : trim($request->languageCode),
        );

        return get_object_vars($trimmed) === get_object_vars($request) ? $request : $trimmed;
    }

    /**
     * Google's URL guidance asks for percent-encoded non-ASCII characters.
     * `siteUrl` stays as given, because it must match the property as Search Console defines it.
     */
    private function encodedRequest(SearchConsoleInspectionCriteria $request): SearchConsoleInspectionCriteria
    {
        try {
            $inspectionUrl = HttpUrlEncoder::toAscii($request->inspectionUrl);
        } catch (SeoInvalidArgumentException) {
            throw SearchConsoleInvalidRequestException::forField(
                'inspectionUrl',
                'a non-ASCII host must be given in its Punycode (xn--) form',
            );
        }

        return $inspectionUrl === $request->inspectionUrl
            ? $request
            : new SearchConsoleInspectionCriteria($inspectionUrl, $request->siteUrl, $request->languageCode);
    }

    private function validateRequest(SearchConsoleInspectionCriteria $request): void
    {
        if ($request->inspectionUrl === '' || !HttpUrlValidator::isValid($request->inspectionUrl)) {
            throw SearchConsoleInvalidRequestException::forField(
                'inspectionUrl',
                'an absolute HTTP or HTTPS URL is required',
            );
        }

        SearchConsoleProperty::validate($request->siteUrl);

        if ($request->languageCode === '') {
            throw SearchConsoleInvalidRequestException::forField(
                'languageCode',
                'must be non-empty when provided',
            );
        }

        // The shape of a BCP 47 tag. Whether Google translates into that language is not checked.
        if ($request->languageCode !== null && preg_match('/\A(?:[A-Za-z]{2,8}|[ix](?=-))(?:-[A-Za-z0-9]{1,8})*\z/i', $request->languageCode) !== 1) {
            throw SearchConsoleInvalidRequestException::forField('languageCode', 'a BCP 47 language tag, such as en-US, is required');
        }
    }

    /**
     * A URL-prefix property covers the URLs that start with it: one scheme, host, port, and folder. A domain property covers
     * every scheme and subdomain. Returns true for a URL-prefix property with a non-ASCII host, because it cannot be compared
     * with the Punycode form of the inspected URL.
     */
    private function isUnderProperty(string $inspectionUrl, string $siteUrl): bool
    {
        if (str_starts_with(strtolower($siteUrl), 'sc-domain:')) {
            $domain = strtolower(substr($siteUrl, strlen('sc-domain:')));

            return str_ends_with('.' . strtolower(HttpUrlValidator::host($inspectionUrl)), '.' . $domain);
        }

        // A non-ASCII host cannot be compared with the Punycode form of the inspected URL.
        return preg_match('/[^\x00-\x7F]/', HttpUrlValidator::host($siteUrl)) === 1
            || str_starts_with(HttpUrlNormalizer::normalize($inspectionUrl), HttpUrlNormalizer::normalize($siteUrl));
    }
}
