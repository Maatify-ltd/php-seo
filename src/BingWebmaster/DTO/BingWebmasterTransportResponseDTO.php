<?php

declare(strict_types=1);

namespace Maatify\Seo\BingWebmaster\DTO;

/** The HTTP status and decoded JSON body that your transport returns. */
final readonly class BingWebmasterTransportResponseDTO
{
    /** @param array<string, mixed> $decodedBody */
    public function __construct(
        public int $httpStatus,
        public array $decodedBody,
    ) {}
}
