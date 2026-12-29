<?php

declare(strict_types=1);

namespace Maatify\Seo\MerchantCenter\Criteria;

/** The account, page, and filter of an aggregate product status request. */
final readonly class MerchantCenterAggregateCriteria
{
    /**
     * @param string $parent as `accounts/{account}`
     * @param ?int $pageSize from 1 to 2147483647; Google lowers a value above 250 to 250, and null leaves the size to Google
     * @param ?string $pageToken the token of the previous result, or null for the first page
     * @param ?string $filter a filter in the form that Google defines, or null for every status
     */
    public function __construct(
        public string $parent,
        public ?int $pageSize = null,
        public ?string $pageToken = null,
        public ?string $filter = null,
    ) {}
}
