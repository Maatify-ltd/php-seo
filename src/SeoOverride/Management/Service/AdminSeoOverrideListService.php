<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Service;

use Maatify\Seo\Common\DTO\PageDTO;
use Maatify\Seo\SeoOverride\Management\Criteria\AdminSeoOverrideListCriteria;
use Maatify\Seo\SeoOverride\Management\DTO\AdminSeoOverrideDTO;
use Maatify\Seo\SeoOverride\Management\Repository\AdminSeoOverrideListRepositoryInterface;

/** Lists, filters, and searches SEO overrides for your admin pages, page by page. */
final readonly class AdminSeoOverrideListService
{
    public function __construct(private AdminSeoOverrideListRepositoryInterface $repository) {}

    /** @return PageDTO<AdminSeoOverrideDTO> */
    public function list(AdminSeoOverrideListCriteria $criteria = new AdminSeoOverrideListCriteria()): PageDTO
    {
        return $this->repository->list($criteria);
    }
}
