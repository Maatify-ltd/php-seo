<?php

declare(strict_types=1);

namespace Maatify\Seo\SeoOverride\Management\Repository\Pdo;

use Maatify\Seo\Common\DTO\PageDTO;
use Maatify\Seo\Common\Service\PdoPageReader;
use Maatify\Seo\SeoOverride\Management\Criteria\AdminSeoOverrideListCriteria;
use Maatify\Seo\SeoOverride\Management\DTO\AdminSeoOverrideDTO;
use Maatify\Seo\SeoOverride\Management\Repository\AdminSeoOverrideListRepositoryInterface;
use Maatify\Seo\SeoOverride\Repository\Pdo\PdoSeoOverrideRepository;
use PDO;

/**
 * Lists the SEO overrides of the `maa_seo_overrides` table. It needs the package maatify/php-persistence.
 *
 * It counts and reads in separate queries, so a write between them can change the numbers. Start a transaction with
 * REPEATABLE READ around the call when they must agree.
 */
final readonly class PdoAdminSeoOverrideListRepository implements AdminSeoOverrideListRepositoryInterface
{
    private PdoPageReader $reader;

    /** @throws \Maatify\Seo\Exception\SeoConfigurationException when maatify/php-persistence is not installed, or the connection does not use PDO::ERRMODE_EXCEPTION, or uses PDO::CASE_UPPER */
    public function __construct(PDO $pdo)
    {
        $this->reader = new PdoPageReader($pdo);
    }

    public function list(AdminSeoOverrideListCriteria $criteria): PageDTO
    {
        $filters = array_filter([
            'entity_type = :filter' => $criteria->entityType,
            'entity_id = :filter' => $criteria->entityId,
            'language_id = :filter' => $criteria->languageId,
            "CONCAT_WS('\n', meta_title, meta_description) COLLATE utf8mb4_unicode_ci LIKE :filter ESCAPE '!'" => $criteria->search === null || $criteria->search === '' ? null : PdoPageReader::contains($criteria->search),
        ], static fn(string|int|null $value): bool => $value !== null);

        return $this->reader->read(
            'maa_seo_overrides',
            ['id', 'created_at', 'updated_at', 'entity_id'],
            $filters,
            $criteria->includeDeleted,
            $criteria->page,
            $criteria->perPage,
            $criteria->sortBy,
            $criteria->sortDirection,
            static fn(array $row): AdminSeoOverrideDTO => AdminSeoOverrideDTO::fromShared(PdoSeoOverrideRepository::fromRow($row)),
        );
    }
}
