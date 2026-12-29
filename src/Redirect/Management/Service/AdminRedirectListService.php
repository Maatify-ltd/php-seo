<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Service;

use Maatify\Seo\Common\DTO\PageDTO;
use Maatify\Seo\Redirect\Management\Criteria\AdminRedirectListCriteria;
use Maatify\Seo\Redirect\Management\DTO\AdminRedirectDTO;
use Maatify\Seo\Redirect\Management\Repository\AdminRedirectListRepositoryInterface;

/** Lists, filters, and searches redirects for your admin pages, page by page. */
final readonly class AdminRedirectListService
{
    public function __construct(private AdminRedirectListRepositoryInterface $repository) {}

    /**
     * Returns one page of redirects. Without criteria, it has the 50 newest active ones. Throws SeoPersistenceException when a
     * stored row has a missing or wrong value.
     *
     * @return PageDTO<AdminRedirectDTO>
     */
    public function list(AdminRedirectListCriteria $criteria = new AdminRedirectListCriteria()): PageDTO
    {
        return $this->repository->list($criteria);
    }
}
