<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\Service;

use Maatify\Seo\BingWebmaster\Contract\BingWebmasterTransportInterface;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterCrawlIssueDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterCrawlStatsDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterRequestDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterSearchStatsDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterTrafficStatsDTO;
use Maatify\Seo\BingWebmaster\Exception\BingWebmasterInvalidRequestException;
use Maatify\Seo\BingWebmaster\Exception\BingWebmasterTransportException;
use Maatify\Seo\BingWebmaster\Mapper\BingWebmasterResponseMapper;
use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;

/**
 * Reads the reports of Bing Webmaster Tools through your transport.
 *
 * `$siteUrl` is the address of your site as it stands in Bing Webmaster Tools.
 */
final readonly class BingWebmasterReportService
{
    public function __construct(
        private BingWebmasterTransportInterface $transport,
        private BingWebmasterResponseMapper $responseMapper = new BingWebmasterResponseMapper(),
    ) {}

    /**
     * The top search queries. Bing updates them every week.
     *
     * @return list<BingWebmasterSearchStatsDTO>
     * @throws BingWebmasterInvalidRequestException Before the request, when $siteUrl is not an absolute HTTP or HTTPS URL.
     * @throws BingWebmasterTransportException When the status of the response is not 2xx.
     * @throws \Maatify\Seo\BingWebmaster\Exception\BingWebmasterMalformedResponseException When the response has another shape.
     */
    public function queries(string $siteUrl): array
    {
        return $this->responseMapper->mapSearchStats($this->get('GetQueryStats', $siteUrl));
    }

    /**
     * The top pages. Bing updates them every week.
     *
     * @return list<BingWebmasterSearchStatsDTO>
     * @throws BingWebmasterInvalidRequestException Before the request, when $siteUrl is not an absolute HTTP or HTTPS URL.
     * @throws BingWebmasterTransportException When the status of the response is not 2xx.
     * @throws \Maatify\Seo\BingWebmaster\Exception\BingWebmasterMalformedResponseException When the response has another shape.
     */
    public function pages(string $siteUrl): array
    {
        return $this->responseMapper->mapSearchStats($this->get('GetPageStats', $siteUrl));
    }

    /**
     * The clicks and impressions of the whole site, also from chat, news, images, and videos. Bing updates them every day.
     *
     * @return list<BingWebmasterTrafficStatsDTO>
     * @throws BingWebmasterInvalidRequestException Before the request, when $siteUrl is not an absolute HTTP or HTTPS URL.
     * @throws BingWebmasterTransportException When the status of the response is not 2xx.
     * @throws \Maatify\Seo\BingWebmaster\Exception\BingWebmasterMalformedResponseException When the response has another shape.
     */
    public function traffic(string $siteUrl): array
    {
        return $this->responseMapper->mapTrafficStats($this->get('GetRankAndTrafficStats', $siteUrl));
    }

    /**
     * What the crawler found in the last six months. Bing updates it every day.
     *
     * @return list<BingWebmasterCrawlStatsDTO>
     * @throws BingWebmasterInvalidRequestException Before the request, when $siteUrl is not an absolute HTTP or HTTPS URL.
     * @throws BingWebmasterTransportException When the status of the response is not 2xx.
     * @throws \Maatify\Seo\BingWebmaster\Exception\BingWebmasterMalformedResponseException When the response has another shape.
     */
    public function crawlStats(string $siteUrl): array
    {
        return $this->responseMapper->mapCrawlStats($this->get('GetCrawlStats', $siteUrl));
    }

    /**
     * The pages with a problem. A page can stay in the list for a few days after you fix it.
     *
     * @return list<BingWebmasterCrawlIssueDTO>
     * @throws BingWebmasterInvalidRequestException Before the request, when $siteUrl is not an absolute HTTP or HTTPS URL.
     * @throws BingWebmasterTransportException When the status of the response is not 2xx.
     * @throws \Maatify\Seo\BingWebmaster\Exception\BingWebmasterMalformedResponseException When the response has another shape.
     */
    public function crawlIssues(string $siteUrl): array
    {
        return $this->responseMapper->mapCrawlIssues($this->get('GetCrawlIssues', $siteUrl));
    }

    /** @return array<string, mixed> */
    private function get(string $method, string $siteUrl): array
    {
        $siteUrl = BlankText::trimUrl($siteUrl);
        if (!HttpUrlValidator::isValid($siteUrl)) {
            throw BingWebmasterInvalidRequestException::forField('siteUrl', 'an absolute HTTP or HTTPS URL is required');
        }

        $response = $this->transport->get(new BingWebmasterRequestDTO($method, $siteUrl));
        if ($response->httpStatus < 200 || $response->httpStatus >= 300) {
            throw BingWebmasterTransportException::forHttpStatus($response->httpStatus, $response->decodedBody);
        }

        return $response->decodedBody;
    }
}
