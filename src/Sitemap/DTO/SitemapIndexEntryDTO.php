<?php

declare(strict_types=1);

namespace Maatify\Seo\Sitemap\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\Sitemap\Mapper\SitemapUrlMapper;

/** One sitemap file in a sitemap index. */
final readonly class SitemapIndexEntryDTO implements \JsonSerializable
{
    public ?string $lastmod;

    public function __construct(
        public string $loc,
        ?string $lastmod = null,
    ) {
        if (BlankText::isBlank($this->loc)) {
            throw SeoInvalidArgumentException::emptyField('loc');
        }
        SitemapUrlMapper::toSitemapLoc($this->loc, 'loc');
        // An empty date from a form or a database column is a missing one.
        $this->lastmod = $lastmod === null || BlankText::isBlank($lastmod) ? null : $lastmod;
        if ($this->lastmod !== null && !SitemapUrlDTO::isValidLastmod($this->lastmod)) {
            throw SeoInvalidArgumentException::invalidValue('lastmod', 'must be YYYY-MM-DD or a full date and time with a time zone.');
        }
    }

    /**
     * @return array{loc: string, lastmod: ?string}
     */
    public function jsonSerialize(): array
    {
        return [
            'loc' => BlankText::trimUrl($this->loc),
            'lastmod' => $this->lastmod === null ? null : trim($this->lastmod),
        ];
    }
}
