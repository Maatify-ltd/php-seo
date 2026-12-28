<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Criteria;

/** The page to inspect and the Search Console property that contains it. */
final readonly class SearchConsoleInspectionCriteria
{
    public function __construct(
        public string $inspectionUrl,
        public string $siteUrl,
        public ?string $languageCode = null,
    ) {}
}
