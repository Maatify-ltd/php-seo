<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Repository;

use Maatify\Seo\Common\DTO\PageDTO;
use Maatify\Seo\Redirect\Management\Criteria\AdminRedirectListCriteria;
use Maatify\Seo\Redirect\Management\DTO\AdminRedirectDTO;

/** Lists the stored redirects page by page. PdoAdminRedirectListRepository is the implementation of the package. */
interface AdminRedirectListRepositoryInterface
{
    /**
     * Combines the filters with AND. Returns the newest ID first when the criteria have no order.
     *
     * @return PageDTO<AdminRedirectDTO>
     */
    public function list(AdminRedirectListCriteria $criteria): PageDTO;
}
