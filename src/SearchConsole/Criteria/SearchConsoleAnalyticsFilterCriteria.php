<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Criteria;

/** Keeps only the rows whose dimension matches the expression. */
final readonly class SearchConsoleAnalyticsFilterCriteria
{
    /**
     * @param string $dimension `query`, `page`, `country`, `device`, `searchAppearance`, or `brandedClassification`
     * @param string $operator `equals`, `notEquals`, `contains`, `notContains`, `includingRegex`, or `excludingRegex`
     */
    public function __construct(
        public string $dimension,
        public string $expression,
        public string $operator = 'equals',
    ) {}

    /** @return array{dimension: string, operator: string, expression: string} */
    public function toRequestBody(): array
    {
        return ['dimension' => $this->dimension, 'operator' => $this->operator, 'expression' => $this->expression];
    }
}
