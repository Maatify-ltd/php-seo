<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use Maatify\Seo\MerchantCenter\DTO\MerchantCenterAggregateRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterProductRequestDTO;
use Maatify\Seo\MerchantCenter\DTO\MerchantCenterTransportResponseDTO;
use Maatify\Seo\MerchantCenter\Exception\MerchantCenterInvalidRequestException;
use Maatify\Seo\MerchantCenter\Contract\MerchantCenterTransportInterface;
use Maatify\Seo\MerchantCenter\Mapper\MerchantCenterResponseMapper;
use Maatify\Seo\MerchantCenter\Service\MerchantCenterDiagnosticsService;
use Maatify\Seo\MetadataTransfer\DTO\SeoMetadataExportDTO;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataExporter;
use Maatify\Seo\MetadataTransfer\Service\SeoMetadataImporter;
use Maatify\Seo\Redirect\Command\CreateRedirectCommand;
use Maatify\Seo\Redirect\Command\UpdateRedirectCommand;
use Maatify\Seo\Redirect\Management\Command\CreateAdminRedirectCommand;
use Maatify\Seo\Robots\DTO\RobotsRuleDTO;
use Maatify\Seo\Robots\Mapper\RobotsTxtRenderer;
use Maatify\Seo\SeoOverride\Command\CreateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Command\UpdateSeoOverrideCommand;
use Maatify\Seo\SeoOverride\Management\Command\CreateSeoOverrideCommand as CreateAdminSeoOverrideCommand;
use Maatify\Seo\Validation\Service\AbsoluteAuthorityUrlLexicalProfile;
use Maatify\Seo\Validation\Service\OpenGraphProtocolValidator;
use Maatify\Seo\Validation\Service\SeoMetaValidator;

function limitsAssertSame(string $label, mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAILED {$label}\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

function limitsMessage(callable $call): string
{
    try {
        $call();
    } catch (Throwable $exception) {
        return $exception::class . ': ' . $exception->getMessage();
    }

    return 'no exception';
}

function limitsRefuses(string $label, string $text, callable $call): void
{
    $message = limitsMessage($call);
    limitsAssertSame("{$label}: {$message}", true, str_contains($message, 'SeoInvalidArgumentException') && str_contains($message, $text));
}

// Crawl-delay.
foreach ([INF, NAN] as $delay) {
    limitsRefuses('crawl delay', 'crawlDelay', static fn() => new RobotsRuleDTO('*', crawlDelay: $delay));
}
foreach (['0.00001' => 0.00001, '0.000025' => 0.000025, '0' => -0.0, '0.5' => 0.5, '10' => 10, '2' => 2.0, '1500000000000000000000' => 1.5E+21] as $text => $delay) {
    limitsAssertSame("crawl delay {$text}", "Crawl-delay: {$text}", explode("\n", (new RobotsTxtRenderer())->renderRule(new RobotsRuleDTO('*', crawlDelay: $delay)))[1]);
}

// The language columns are INT UNSIGNED.
foreach ([
    static fn(int $id) => new CreateRedirectCommand('product', $id, 'a', 'product', '1'),
    static fn(int $id) => new CreateAdminRedirectCommand('product', $id, 'a', 'product', '1'),
    static fn(int $id) => new CreateSeoOverrideCommand('product', '1', $id, 'Title', null),
    static fn(int $id) => new CreateAdminSeoOverrideCommand('product', '1', $id, 'Title', null),
] as $index => $create) {
    limitsAssertSame("largest language ID {$index}", 'no exception', limitsMessage(static fn() => $create(4_294_967_295)));
    limitsRefuses("language ID {$index}", '4294967295', static fn() => $create(4_294_967_296));
    limitsRefuses("language ID 0 {$index}", 'positive integer', static fn() => $create(0));
}

// The columns are utf8mb4.
foreach ([
    'requestedSlug' => static fn() => new CreateRedirectCommand('product', 1, "caf\xE9", 'product', '1'),
    'targetEntityId' => static fn() => new UpdateRedirectCommand(1, 'product', "\xFF", 301),
    'metaTitle' => static fn() => new CreateSeoOverrideCommand('product', '1', 1, "caf\xE9", null),
    'metaDescription' => static fn() => new UpdateSeoOverrideCommand(1, null, "caf\xE9"),
] as $field => $create) {
    limitsRefuses($field, "[{$field}] is invalid: Expected valid UTF-8", $create);
}

// Export and import.
foreach (['exportSeoOverrides' => 'seo_overrides', 'exportRedirects' => 'redirects'] as $method => $field) {
    limitsRefuses($method, $field, static fn() => (new ReflectionMethod(SeoMetadataExporter::class, $method))->invoke(new SeoMetadataExporter(), ['x']));
}
$row = ['entity_type' => '', 'language_id' => 0];
foreach (['seo_overrides' => 3, 'redirects' => 4] as $section => $errorsOfRow) {
    $data = [...['seo_overrides' => [], 'redirects' => []], $section => array_fill(0, 40_000, $row)];
    $start = hrtime(true);
    $errors = (new SeoMetadataImporter())->validate(['schema_version' => SeoMetadataExportDTO::SCHEMA_VERSION, 'data' => $data]);
    $seconds = (hrtime(true) - $start) / 1e9;
    limitsAssertSame("{$section} errors", [40_000 * $errorsOfRow, "{$section}[0].entity_type must be a non-empty string."], [count($errors), $errors[0] ?? null]);
    limitsAssertSame("many {$section} errors stay fast: {$seconds}", true, $seconds < 5);
}

// Merchant Center resource names.
$transport = new class implements MerchantCenterTransportInterface {
    public int $calls = 0;

    public function getProduct(MerchantCenterProductRequestDTO $request): MerchantCenterTransportResponseDTO
    {
        return $this->respond();
    }

    public function listAggregateProductStatuses(MerchantCenterAggregateRequestDTO $request): MerchantCenterTransportResponseDTO
    {
        return $this->respond();
    }

    private function respond(): MerchantCenterTransportResponseDTO
    {
        $this->calls++;

        throw new LogicException('The transport was called.');
    }
};
$service = new MerchantCenterDiagnosticsService($transport, new MerchantCenterResponseMapper());
foreach (['a?b', 'a#b', 'a%2Fb', "a\r\nb", "a\x7Fb", 'a\\b', '.', '..'] as $part) {
    foreach ([
        static fn() => $service->getProductDiagnostics(new MerchantCenterProductRequestDTO("accounts/123/products/{$part}")),
        static fn() => $service->getProductDiagnostics(new MerchantCenterProductRequestDTO("accounts/{$part}/products/1")),
        static fn() => $service->listAggregateProductDiagnostics(new MerchantCenterAggregateRequestDTO("accounts/{$part}")),
    ] as $index => $call) {
        limitsAssertSame("name {$index} " . rawurlencode($part), MerchantCenterInvalidRequestException::class, explode(':', limitsMessage($call))[0]);
    }
}
limitsAssertSame('refused names do not reach the transport', 0, $transport->calls);
foreach (['en~US~sku123', 'local~en~US~sku.1', '..a', 'ZW5-VVN-c2t1LzEyMw', 'en~US~sku 1', 'en~US~قميص'] as $part) {
    limitsMessage(static fn() => $service->getProductDiagnostics(new MerchantCenterProductRequestDTO("accounts/123/products/{$part}")));
}
limitsAssertSame('valid names reach the transport', 6, $transport->calls);

// Long URLs in a sitemap or robots.txt.
foreach (['a', '%20', 'ع', 'a-%C3%A9/'] as $part) {
    $long = str_repeat($part, 100_000);
    foreach (["https://example.com/{$long}", "https://example.com/?q={$long}", "https://example.com/#{$long}"] as $url) {
        limitsAssertSame("long URL with {$part}", [true, false, false, false], [
            AbsoluteAuthorityUrlLexicalProfile::accepts($url, true),
            AbsoluteAuthorityUrlLexicalProfile::accepts($url . '%2', true),
            AbsoluteAuthorityUrlLexicalProfile::accepts($url . '<', true),
            AbsoluteAuthorityUrlLexicalProfile::accepts($url . "\xFF", true),
        ]);
    }
}

foreach (['http://[::1]/' => true, 'http://[v1.a%2]/' => false, 'http://[v1.a%2F]/' => true, 'http://a%2/' => false] as $url => $expected) {
    limitsAssertSame($url, $expected, AbsoluteAuthorityUrlLexicalProfile::accepts($url, true));
}

// PHP warns when NAN becomes text.
set_error_handler(static fn(int $code, string $message): never => throw new ErrorException($message));
limitsAssertSame('a title of NAN is missing', 'missing_title', SeoMetaValidator::validate(['title' => NAN])->issues[0]->code);

limitsAssertSame('an Open Graph title of NAN', true, (new OpenGraphProtocolValidator())->validate(['openGraph' => ['title' => NAN, 'url' => NAN]])->diagnostics !== []);

echo "Service input limits tests passed\n";
