<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Repository;

use Maatify\Seo\Common\DTO\PageDTO;
use Maatify\Seo\SeoOverride\Management\Criteria\AdminSeoOverrideListCriteria;
use Maatify\Seo\SeoOverride\Management\DTO\AdminSeoOverrideDTO;

/** Lists the stored SEO overrides page by page. PdoAdminSeoOverrideListRepository is the implementation of the package. */
interface AdminSeoOverrideListRepositoryInterface
{
    /**
     * Combines the filters with AND. Returns the newest ID first when the criteria have no order.
     *
     * @return PageDTO<AdminSeoOverrideDTO>
     */
    public function list(AdminSeoOverrideListCriteria $criteria): PageDTO;
}
