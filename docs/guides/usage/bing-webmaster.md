# Bing Webmaster reports

[Back to the usage guide](../USAGE_GUIDE.md)

`BingWebmasterReportService` reads the reports of [Bing Webmaster Tools](https://www.bing.com/webmasters): which searches bring visitors,
and which pages Bing could not read. It only reads, and changes nothing in your account.

The package builds the request and explains the response. Your application sends it.

## 1. Get an API key

Add your site to Bing Webmaster Tools, and [prove that you own it](bing.md#get-found). Then open **Settings > API access**,
accept the terms the first time, and choose **API Key > Generate API Key**. The key opens every site of your account, so keep it on the server, outside your code.

## 2. Send the request

Implement `BingWebmasterTransportInterface` with your HTTP client. This one uses cURL:

```php
use Maatify\Seo\BingWebmaster\Contract\BingWebmasterTransportInterface;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterRequestDTO;
use Maatify\Seo\BingWebmaster\DTO\BingWebmasterTransportResponseDTO;

final class CurlBingWebmasterTransport implements BingWebmasterTransportInterface
{
    public function __construct(private string $apiKey)
    {
    }

    public function get(BingWebmasterRequestDTO $request): BingWebmasterTransportResponseDTO
    {
        $curl = curl_init($request->url() . '&apikey=' . rawurlencode($this->apiKey));
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
        ]);
        $json = curl_exec($curl);
        if (!is_string($json)) {
            throw new RuntimeException('Bing Webmaster could not be reached: ' . curl_error($curl));
        }
        $body = json_decode($json, true);

        return new BingWebmasterTransportResponseDTO(curl_getinfo($curl, CURLINFO_RESPONSE_CODE), is_array($body) ? $body : []);
    }
}
```

The key is a part of the address, so do not write the full address to a log. Microsoft recommends
[OAuth](https://learn.microsoft.com/en-us/bingwebmaster/oauth2) instead of a key, for example to read the sites of your customers. The scope
`webmaster.read` is enough. With OAuth, leave out `&apikey=` and send the header `Authorization: Bearer <access token>`. The OAuth sample of
Microsoft uses the host `www.bing.com` instead of `ssl.bing.com`. The package was tested with a key and `ssl.bing.com`, not with OAuth.

## 3. Read the reports

```php
use Maatify\Seo\BingWebmaster\Service\BingWebmasterReportService;

$reports = new BingWebmasterReportService(new CurlBingWebmasterTransport($apiKey));

foreach ($reports->queries('https://example.com/') as $row) {
    echo $row->date, ' ', $row->name, ': ', $row->clicks, " clicks\n";
}

foreach ($reports->crawlIssues('https://example.com/') as $page) {
    echo $page->url, ': ', implode(', ', array_column($page->issues, 'name')), "\n";
}
```

Write the address of the site as it stands in Bing Webmaster Tools.

| Method | What it returns | Updated |
| --- | --- | --- |
| `queries()` | Clicks, impressions, and average positions of the top search queries | Every week |
| `pages()` | The same for the top pages, with the URL in `name` | Every week |
| `traffic()` | Clicks and impressions of the whole site, also from chat, news, images, and videos | Every day |
| `crawlStats()` | How many pages Bing read, has in its index, and could not read, for the last six months | Every day |
| `crawlIssues()` | The pages with a problem, such as `Code4xx`, `DnsErrors`, or `BlockedByRobotsTxt` | A fixed page can stay for a few days |

- **Dates:** each row of the first four reports belongs to one `date`. Bing takes no dates in the request, so filter the rows yourself.
- **Weekly reports:** `queries()` and `pages()` have one row per name and week, so the same query can come back for several weeks.
- **Positions:** `averageClickPosition` is `null` when Bing has no value. In our check it was `null` in every row, also in rows with clicks, so
  use `averageImpressionPosition`.
- **Long lists:** in our check, `crawlIssues()` returned exactly 2,000 rows, so the list may not be complete.
- **Several problems:** `issues` is a list, because a page can have more than one. `issueFlags` is the number that Bing sent. It also holds a
  problem that the package does not know yet.

## Errors

| Exception | Meaning |
| --- | --- |
| `BingWebmasterInvalidRequestException` | The address of the site is wrong. Nothing was sent. |
| `BingWebmasterTransportException` | Bing refused the request. The message gives the status and the reason of Bing, such as `InvalidApiKey`. `isRetryable()` is `true` when there were too many requests, and for status 503. |
| `BingWebmasterMalformedResponseException` | The response is not the report that Microsoft documents. The message names the field. |

The package follows the [documentation of Microsoft](https://learn.microsoft.com/en-us/bingwebmaster/), and its tests use the sample
responses there. On December 28, 2026 it also read all five reports of a real site.
[`bing-webmaster-reports.php`](../../../examples/bing-webmaster-reports.php) runs with sample responses.
