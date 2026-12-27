<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\DTO;

/** The text of a robots.txt file, for the robots.txt validators. */
final readonly class RobotsTxtValidationInputDTO
{
    public function __construct(
        public string $content,
    ) {}
}
