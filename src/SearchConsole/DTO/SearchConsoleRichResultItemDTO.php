<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\DTO;

use Maatify\Seo\Common\Service\ListItems;

/** One rich result item, with its name and issues. */
final readonly class SearchConsoleRichResultItemDTO implements \JsonSerializable
{
    /**
     * A value is null when Google does not send it.
     *
     * @param list<SearchConsoleRichResultIssueDTO> $issues
     */
    public function __construct(
        public ?string $name,
        public array $issues,
    ) {
        ListItems::requireInstances($issues, SearchConsoleRichResultIssueDTO::class, 'issues');
    }

    /** @return array{name: ?string, issues: list<array{issue_message: string, severity: string}>} */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'issues' => array_map(
                static fn(SearchConsoleRichResultIssueDTO $issue): array => $issue->jsonSerialize(),
                $this->issues,
            ),
        ];
    }
}
