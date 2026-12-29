<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Criteria;

/** The page to inspect and the Search Console property that contains it. */
final readonly class SearchConsoleInspectionCriteria
{
    /**
     * @param string $inspectionUrl an absolute HTTP or HTTPS URL inside the property
     * @param string $siteUrl the property as Search Console names it: a URL with a slash at its end, or `sc-domain:example.com`
     * @param ?string $languageCode a BCP 47 tag, such as `en-US`, for the messages of Google, or null for none
     */
    public function __construct(
        public string $inspectionUrl,
        public string $siteUrl,
        public ?string $languageCode = null,
    ) {}
}
