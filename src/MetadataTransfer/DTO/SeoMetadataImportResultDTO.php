<?php

declare(strict_types=1);

namespace Maatify\Seo\MetadataTransfer\DTO;

/** The counts and errors of an import. A dry run counts the valid records and does not look for existing ones. */
final readonly class SeoMetadataImportResultDTO implements \JsonSerializable
{
    /**
     * @param int $created the new records, or in a dry run the valid ones
     * @param int $updated always 0, because an import only creates records
     * @param int $skipped the deleted records, and those without a repository
     * @param int $failed the number of errors; one row can have several when the form is wrong
     * @param list<string> $errors each names the section and the position of the row, such as `redirects[2]`, when it is about a row
     */
    public function __construct(
        public int $created = 0,
        public int $updated = 0,
        public int $skipped = 0,
        public int $failed = 0,
        public array $errors = [],
        public bool $dryRun = false,
    ) {}

    /** @return array{created:int, updated:int, skipped:int, failed:int, errors:list<string>, dry_run:bool} */
    public function toArray(): array
    {
        return $this->jsonSerialize();
    }

    /** @return array{created:int, updated:int, skipped:int, failed:int, errors:list<string>, dry_run:bool} */
    public function jsonSerialize(): array
    {
        return [
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'failed' => $this->failed,
            'errors' => $this->errors,
            'dry_run' => $this->dryRun,
        ];
    }
}
