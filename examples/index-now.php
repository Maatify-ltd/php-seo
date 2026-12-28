<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\IndexNow\Contract\IndexNowTransportInterface;
use Maatify\Seo\IndexNow\DTO\IndexNowRequestDTO;
use Maatify\Seo\IndexNow\Service\IndexNowService;

// This transport only prints the request. Your transport sends it.
final class SampleIndexNowTransport implements IndexNowTransportInterface
{
    public function submit(IndexNowRequestDTO $request): int
    {
        echo 'POST ' . $request->endpoint . "\n";
        echo json_encode($request->toRequestBody(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";

        return 200;
    }
}

$result = (new IndexNowService(new SampleIndexNowTransport()))->submit([
    'https://example.com/shoes/running',
    'https://example.com/shoes/light',
], 'example-key-1234');

echo "Accepted URLs: {$result->urlCount}\n";
