<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Validation\DTO\SeoCompanionValidationResultDTO;
use Maatify\Seo\Validation\DTO\SeoValidationContextDTO;

/** Runs SeoMetaValidator and adds the findings of the Open Graph protocol rules. */
final class OpenGraphProtocolValidator
{
    /**
     * Does the same as SeoMetaValidator::validateWithCompanion(). $context is not used.
     *
     * @param array<string, mixed>|object $meta the same values as for SeoMetaValidator::validate()
     * @param array<string, mixed> $options the options of SeoMetaValidator::validate()
     * @throws \Maatify\Seo\Exception\SeoInvalidArgumentException In the same cases as SeoMetaValidator::validate().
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
