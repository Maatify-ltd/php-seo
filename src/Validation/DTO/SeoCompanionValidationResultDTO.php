<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

use Maatify\Seo\Exception\SeoInvalidArgumentException;

/**
 * The diagnostics of a protocol or Google validator. `legacy` holds the general SEO issues, and is null for a validator that
 * does not run SeoMetaValidator. An issue in `legacy` can also be in the diagnostics, so do not add the two counts.
 */
final readonly class SeoCompanionValidationResultDTO implements \JsonSerializable
{
    /** @var list<SeoCompanionDiagnosticDTO> */
    public array $diagnostics;

    /**
     * @param array<mixed> $diagnostics a list of SeoCompanionDiagnosticDTO
     * @throws SeoInvalidArgumentException When $diagnostics is not such a list.
     */
    public function __construct(
        public ?SeoValidationResultDTO $legacy = null,
        array $diagnostics = [],
    ) {
        if (!array_is_list($diagnostics)) {
            throw SeoInvalidArgumentException::invalidValue('diagnostics', 'Expected a list of companion diagnostics.');
        }

        $validatedDiagnostics = [];
        foreach ($diagnostics as $index => $diagnostic) {
            if (!$diagnostic instanceof SeoCompanionDiagnosticDTO) {
                throw SeoInvalidArgumentException::invalidValue("diagnostics.{$index}", 'Expected a SeoCompanionDiagnosticDTO.');
            }

            $validatedDiagnostics[] = $diagnostic;
        }

        $this->diagnostics = $validatedDiagnostics;
    }

    /** @return array{legacy: array<string, mixed>|null, diagnostics: list<array<string, mixed>>} */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** @return array{legacy: array<string, mixed>|null, diagnostics: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return [
            'legacy' => $this->legacy?->toArray(),
            'diagnostics' => array_map(
                static fn(SeoCompanionDiagnosticDTO $diagnostic): array => $diagnostic->toArray(),
                $this->diagnostics,
            ),
        ];
    }
}
