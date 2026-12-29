<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\PhpPersistence\Pagination\Config\PaginationConfig;
use Maatify\PhpPersistence\Pagination\Criteria\PageRequest;
use Maatify\PhpPersistence\Pagination\Criteria\PdoPaginationQueryDescriptor;
use Maatify\PhpPersistence\Pagination\Enum\SortDirectionEnum;
use Maatify\PhpPersistence\Pagination\Repository\PdoPaginator;
use Maatify\PhpPersistence\Pagination\ValueObject\SortWhitelist;
use Maatify\Seo\Common\DTO\PageDTO;
use Maatify\Seo\Exception\SeoConfigurationException;
use PDO;

/**
 * Reads a page of a package table with maatify/php-persistence.
 *
 * @internal
 */
final readonly class PdoPageReader
{
    /** @throws SeoConfigurationException when the connection has a wrong setting */
    public function __construct(private PDO $pdo)
    {
        PdoSettings::requireSupported($pdo);
    }

    /**
     * Reads one page and both counts, in separate queries. $table and the keys of $filters go into the SQL as they are, so they
     * must not come from a request. A wrong page gives the first one, a missing page size gives 50, the limit is 200, an
     * unknown sort gives the ID, and an unknown direction gives DESC.
     *
     * @template T of object
     *
     * @param non-empty-list<non-empty-string> $sorts the columns that a request can sort by
     * @param array<string, string|int> $filters SQL conditions, each with the value of its one placeholder, which is `:filter`
     * @param bool $includeDeleted whether soft-deleted rows are counted and returned
     * @param callable(array<string, mixed>): T $mapper
     *
     * @return PageDTO<T>
     */
    public function read(string $table, array $sorts, array $filters, bool $includeDeleted, int $page, ?int $perPage, ?string $sortBy, ?string $sortDirection, callable $mapper): PageDTO
    {
        $visible = $includeDeleted ? '1 = 1' : 'deleted_at IS NULL';
        $where = $visible;
        $parameters = [];
        foreach ($filters as $condition => $value) {
            $name = 'filter_' . count($parameters);
            $where .= ' AND ' . str_replace(':filter', ':' . $name, $condition);
            $parameters[$name] = $value;
        }

        $result = (new PdoPaginator())->paginate(
            $this->pdo,
            new PdoPaginationQueryDescriptor("SELECT COUNT(*) FROM {$table} WHERE {$visible}", [], "SELECT COUNT(*) FROM {$table} WHERE {$where}", $parameters, "SELECT * FROM {$table} WHERE {$where}", $parameters),
            new PageRequest($page, $perPage, $sortBy, $sortDirection),
            new PaginationConfig(new SortWhitelist(array_combine($sorts, $sorts)), 'id', SortDirectionEnum::Desc, 'id', SortDirectionEnum::Desc, defaultPerPage: 50),
            $mapper,
        );

        return new PageDTO($result->data, $result->page, $result->perPage, $result->total, $result->filtered, $result->totalPages, $result->hasNext, $result->hasPrevious);
    }

    /** The value of a LIKE condition with ESCAPE '!' that finds the text anywhere. */
    public static function contains(string $text): string
    {
        return '%' . strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }
}
