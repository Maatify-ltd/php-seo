<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\IndexNow\Contract\IndexNowTransportInterface;
use Maatify\Seo\IndexNow\DTO\IndexNowRequestDTO;
use Maatify\Seo\IndexNow\Exception\IndexNowException;
use Maatify\Seo\IndexNow\Exception\IndexNowInvalidRequestException;
use Maatify\Seo\IndexNow\Exception\IndexNowTransportException;
use Maatify\Seo\IndexNow\Service\IndexNowService;

/*
 * The IndexNow request and the meaning of its response. The cases follow the IndexNow documentation; none was captured.
 */

function indexNowAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "Assertion failed: {$label}\nExpected:\n" . var_export($expected, true) . "\nActual:\n" . var_export($actual, true) . "\n");
        exit(1);
    }
}

final class IndexNowTestTransport implements IndexNowTransportInterface
{
    public ?IndexNowRequestDTO $request = null;

    public function __construct(private readonly int $status = 200) {}

    public function submit(IndexNowRequestDTO $request): int
    {
        $this->request = $request;

        return $this->status;
    }
}

/** @param array<mixed> $urls */
function indexNowRejected(array $urls, string $key = 'abcd-1234', ?string $keyLocation = null): string
{
    $transport = new IndexNowTestTransport();
    try {
        (new IndexNowService($transport))->submit($urls, $key, $keyLocation);
    } catch (IndexNowInvalidRequestException $exception) {
        indexNowAssertSame('nothing was sent', null, $transport->request);

        return preg_match('/\[(.*?)]/', $exception->getMessage(), $matches) === 1 ? $matches[1] : '';
    }

    return 'accepted';
}

$transport = new IndexNowTestTransport();
$result = (new IndexNowService($transport))->submit([
    ' https://WWW.example.com/a',
    'http://www.example.com/قهوة?f[]=1',
    'https://WWW.example.com/a',
], 'abcd-1234');
indexNowAssertSame('the endpoint', 'https://api.indexnow.org/indexnow', $transport->request?->endpoint);
indexNowAssertSame('the body', [
    'host' => 'www.example.com',
    'key' => 'abcd-1234',
    'urlList' => ['https://WWW.example.com/a', 'http://www.example.com/%D9%82%D9%87%D9%88%D8%A9?f%5B%5D=1'],
], $transport->request?->toRequestBody());
indexNowAssertSame('the result', ['http_status' => 200, 'url_count' => 2, 'is_key_pending' => false], $result->jsonSerialize());

$transport = new IndexNowTestTransport(202);
$result = (new IndexNowService($transport, 'https://www.bing.com/indexnow'))->submit(['https://example.com/shop/a'], 'abcd-1234', 'https://example.com/shop/key.txt');
indexNowAssertSame('a key that is not read yet', true, $result->isKeyPending);
indexNowAssertSame('another endpoint', 'https://www.bing.com/indexnow', $transport->request?->endpoint);
indexNowAssertSame('a key file elsewhere', ['host', 'key', 'keyLocation', 'urlList'], array_keys($transport->request?->toRequestBody() ?? []));

$url = 'https://example.com/a';
indexNowAssertSame('10,000 URLs', 'accepted', indexNowRejected(array_fill(0, 10000, $url)));
indexNowAssertSame('an @ in the path', 'accepted', indexNowRejected(['https://example.com/@user?mail=a@b']));
indexNowAssertSame('the longest key', 'accepted', indexNowRejected([$url], str_repeat('a', 128)));
indexNowAssertSame('a home page without a path', 'accepted', indexNowRejected(['https://example.com', 'https://example.com?a=/b'], keyLocation: 'https://example.com/key.txt'));
indexNowAssertSame('a slash in the query of the key file', 'accepted', indexNowRejected([$url], keyLocation: 'https://example.com/key.txt?a=/b/c'));
foreach ([
    ['urls', []],
    ['urls', array_fill(0, 10001, $url)],
    ['urls.0', ['/a']],
    ['urls.1', [$url, 1]],
    ['urls.1', [$url, 'https://www.example.com/a']],
    ['urls.0', ['https://مثال.com/a']],
    ['urls.0', ['https://user:pass@example.com/a']],
    ['urls.0', ['https://example.com?/shop/a'], 'abcd-1234', 'https://example.com/shop/key.txt'],
    ['urls.0', ['https://example.com/a#/shop/a/'], 'abcd-1234', 'https://example.com/shop/key.txt'],
    ['key', [$url], 'abcdefg'],
    ['key', [$url], str_repeat('a', 129)],
    ['key', [$url], 'abcd_1234'],
    ['key', [$url], "abcd-1234\n"],
    ['keyLocation', [$url], 'abcd-1234', '/key.txt'],
    ['urls.0', [$url], 'abcd-1234', 'https://www.example.com/key.txt'],
    ['urls.0', [$url], 'abcd-1234', 'https://example.com/shop/key.txt'],
    ['urls.0', ['https://example.com/shop/../a'], 'abcd-1234', 'https://example.com/shop/key.txt'],
    ['urls.0', ['https://example.com/shopping'], 'abcd-1234', 'https://example.com/shop/key.txt'],
] as $case) {
    indexNowAssertSame('rejects ' . substr((string) json_encode($case), 0, 200), $case[0], indexNowRejected($case[1], $case[2] ?? 'abcd-1234', $case[3] ?? null));
}

foreach ([400 => false, 403 => false, 422 => false, 429 => true, 500 => false, 503 => true, 302 => false] as $status => $isRetryable) {
    try {
        (new IndexNowService(new IndexNowTestTransport($status)))->submit([$url], 'abcd-1234');
        indexNowAssertSame("status {$status}", 'an exception', 'no exception');
    } catch (IndexNowException $exception) {
        indexNowAssertSame("status {$status}", [true, $isRetryable, 500, false, ['provider_http_status' => $status]], [$exception instanceof IndexNowTransportException && $exception->httpStatus === $status, $exception->isRetryable(), $exception->getHttpStatus(), $exception->isSafe(), $exception->getMeta()]);
    }
}
$invalid = IndexNowInvalidRequestException::forField('key', 'wrong');
indexNowAssertSame('an invalid request', [400, true], [$invalid->getHttpStatus(), $invalid->isSafe()]);

echo "IndexNow tests passed\n";
