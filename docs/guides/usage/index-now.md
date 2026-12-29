# IndexNow

[Back to the usage guide](../USAGE_GUIDE.md)

[IndexNow](https://www.indexnow.org/documentation) tells search engines at once which pages are new, changed, or removed.
Bing, Yandex, Naver, Seznam, and others support it. Google does not take part, so keep your sitemap too.

The package checks and builds the request, and explains the response. Your application sends it.

## 1. Create a key

Choose a key of 8 to 128 letters, digits, or hyphens. Save it in a text file at the root of your site, named after the
key: for the key `example-key-1234`, the file `https://example.com/example-key-1234.txt` holds the text `example-key-1234`.
The search engine must be able to open the file without a login. Do not share the key or the address of the file, because
anyone who has them can submit pages for your site. Each subdomain needs its own key file.

## 2. Send the request

Implement `IndexNowTransportInterface` with your HTTP client. This one uses cURL:

```php
use Maatify\Seo\IndexNow\Contract\IndexNowTransportInterface;
use Maatify\Seo\IndexNow\DTO\IndexNowRequestDTO;

final class CurlIndexNowTransport implements IndexNowTransportInterface
{
    public function submit(IndexNowRequestDTO $request): int
    {
        $curl = curl_init($request->endpoint);
        curl_setopt_array($curl, [
            CURLOPT_POSTFIELDS => json_encode($request->toRequestBody(), JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        if (curl_exec($curl) === false) {
            throw new RuntimeException('IndexNow could not be reached: ' . curl_error($curl));
        }

        return curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    }
}
```

## 3. Submit your pages

```php
use Maatify\Seo\IndexNow\Service\IndexNowService;

$result = (new IndexNowService(new CurlIndexNowTransport()))->submit([
    'https://example.com/shoes/running',
    'https://example.com/shoes/light',
], 'example-key-1234');

echo $result->urlCount;
```

All pages of one call must have the same host, and no user name or password in the URL. For more than 10,000 pages, use `array_chunk()` and call it for each part.
Write a non-ASCII host in Punycode, or the call throws `IndexNowInvalidRequestException`. A repeated URL is sent once. An exception from your own
transport reaches you unchanged.
Submit a page only when it changes. Bing prefers each change at once over many together. The service sends to `api.indexnow.org`, which shares the pages with every search
engine that supports IndexNow. To use the address of one search engine, pass it as the second argument of `IndexNowService`.

If the key file is not at the root, pass its URL as the third argument of `submit()`. It then covers only the pages in its
folder and below.

| Result | Meaning |
| --- | --- |
| `IndexNowResultDTO` | The request was accepted. With `isKeyPending`, the search engine has yet to read your key file. Neither means that the pages are indexed. |
| `IndexNowInvalidRequestException` | A value is wrong. The message names it, and nothing was sent. |
| `IndexNowTransportException` | The search engine refused the request. The message gives the status and its meaning, and `isRetryable()` is `true` for 429 and 503 only. |

The [IndexNow FAQ](https://www.indexnow.org/faq) asks you to wait at least 5 minutes before you submit the same page again. After a 429, follow the
`Retry-After` header, and wait at least 10 minutes for the same page.

On 2026-12-28, `api.indexnow.org` accepted one page from this package with status 202, so `isKeyPending` was `true`. Bing read the key file
two seconds later. Status 200, `keyLocation`, several pages in one call, and refused requests were not tested with the live service.
The meanings of 400, 403, 422, and 429 come from the IndexNow documentation.
[`index-now.php`](../../../examples/index-now.php) shows a request without sending it.
