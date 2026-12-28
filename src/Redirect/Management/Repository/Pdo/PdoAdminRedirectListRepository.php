<?php

declare(strict_types=1);

namespace Maatify\Seo\Redirect\Management\Repository\Pdo;

use Maatify\Seo\Common\DTO\PageDTO;
use Maatify\Seo\Common\Service\PdoPageReader;
use Maatify\Seo\Redirect\Management\Criteria\AdminRedirectListCriteria;
use Maatify\Seo\Redirect\Management\DTO\AdminRedirectDTO;
use Maatify\Seo\Redirect\Management\Repository\AdminRedirectListRepositoryInterface;
use Maatify\Seo\Redirect\Repository\Pdo\PdoRedirectRepository;
use PDO;

/**
 * Lists the redirects of the `maa_seo_redirects` table. It needs the package maatify/php-persistence.
 *
 * It counts and reads in separate queries, so a write between them can change the numbers. Start a transaction with
 * REPEATABLE READ around the call when they must agree.
 */
final readonly class PdoAdminRedirectListRepository implements AdminRedirectListRepositoryInterface
{
    private PdoPageReader $reader;

    /** @throws \Maatify\Seo\Exception\SeoConfigurationException when maatify/php-persistence is not installed, or the connection does not use PDO::ERRMODE_EXCEPTION, or uses PDO::CASE_UPPER */
    public function __construct(PDO $pdo)
    {
        $this->reader = new PdoPageReader($pdo);
    }

    public function list(AdminRedirectListCriteria $criteria): PageDTO
    {
        $filters = array_filter([
            'entity_type = :filter' => $criteria->entityType,
            'language_id = :filter' => $criteria->languageId,
            'target_entity_type = :filter' => $criteria->targetEntityType,
            'target_entity_id = :filter' => $criteria->targetEntityId,
            'http_status = :filter' => $criteria->httpStatus,
            "requested_slug COLLATE utf8mb4_unicode_ci LIKE :filter ESCAPE '!'" => $criteria->search === null || $criteria->search === '' ? null : PdoPageReader::contains($criteria->search),
        ], static fn(string|int|null $value): bool => $value !== null);

        return $this->reader->read(
            'maa_seo_redirects',
            ['id', 'created_at', 'requested_slug'],
            $filters,
            $criteria->includeDeleted,
            $criteria->page,
            $criteria->perPage,
            $criteria->sortBy,
            $criteria->sortDirection,
            static fn(array $row): AdminRedirectDTO => AdminRedirectDTO::fromShared(PdoRedirectRepository::fromRow($row)),
        );
    }
}
