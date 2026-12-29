<?php

declare(strict_types=1);

namespace Maatify\Seo\Social\ValueObject;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** An `og:audio` file and its optional properties. */
final readonly class SocialAudio
{
    public string $url;
    public ?string $secureUrl;

    /**
     * A blank URL is accepted, and OpenGraphBuilder then writes no tag of this file.
     *
     * @throws SeoInvalidArgumentException When another URL is not a valid absolute HTTP or HTTPS URL.
     */
    public function __construct(
        string $url,
        ?string $secureUrl = null,
        public ?string $type = null,
    ) {
        $this->url = HttpUrlValidator::requireValidOrBlank($url, 'audio');
        $this->secureUrl = HttpUrlValidator::requireValidOrBlank($secureUrl, 'audio secureUrl');
    }
}
