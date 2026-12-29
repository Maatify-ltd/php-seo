<?php

declare(strict_types=1);

namespace Maatify\Seo\Preview\DTO;

/**
 * The data of a search result preview. SerpPreviewFactory fills $warnings when the title, description, or canonical URL is missing.
 * The constructor checks nothing.
 */
final readonly class SerpPreviewDTO implements \JsonSerializable
{
    /**
     * @param string|null $displayUrl the host and path, without the scheme, port, and query
     * @param list<string> $warnings what is missing, as English texts
     * @param int|null $score a value of your own, such as a validation score; SerpPreviewFactory leaves it null
     * @param string|null $status a value of your own; SerpPreviewFactory leaves it null
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public ?string $url,
        public ?string $displayUrl,
        public string $robots,
        public array $warnings = [],
        public ?int $score = null,
        public ?string $status = null,
    ) {}

    /** @return array{title:string, description:?string, url:?string, display_url:?string, robots:string, warnings:list<string>, score:?int, status:?string} */
    public function toArray(): array
    {
        return $this->jsonSerialize();
    }

    /** @return array{title:string, description:?string, url:?string, display_url:?string, robots:string, warnings:list<string>, score:?int, status:?string} */
    public function jsonSerialize(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'url' => $this->url,
            'display_url' => $this->displayUrl,
            'robots' => $this->robots,
            'warnings' => $this->warnings,
            'score' => $this->score,
            'status' => $this->status,
        ];
    }
}
