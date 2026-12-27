<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;

/** Runs SeoMetaValidator and adds the findings of the Open Graph protocol rules. */
final class OpenGraphProtocolValidator
{
    /**
     * @param array<string, mixed>|object $meta
     * @param array<string, mixed> $options
     */
    public function validate(
        array|object $meta,
        array $options = [],
        ?SeoValidationContextDTO $context = null,
    ): SeoCompanionValidationResultDTO {
        $legacy = SeoMetaValidator::validate($meta, $options);

        return OpenGraphValidationSupport::build($meta, $legacy, $context);
    }
}
