<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\DTO;

/** The HTTP status and decoded JSON body that your transport returns. */
final readonly class MerchantCenterTransportResponseDTO
{
    /**
     * @param array<string, mixed> $decodedBody
     */
    public function __construct(
        public int $httpStatus,
        public array $decodedBody,
    ) {}
}
