<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\DTO;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\Exception\SeoInvalidArgumentException;

/** One breadcrumb: its name, position, and URL. The last breadcrumb may omit the URL. */
final readonly class BreadcrumbItemDTO implements \JsonSerializable
{
    /**
     * @param string|null $url an absolute HTTP or HTTPS URL. Null omits `item`, which Google allows for the last breadcrumb only.
     * @param int $position 1 for the first breadcrumb
     * @throws SeoInvalidArgumentException When the name is blank, the URL is not valid, or the position is below 1.
     */
    public function __construct(
        public string $name,
        public ?string $url,
        public int $position,
    ) {
        if (BlankText::isBlank($this->name)) {
            throw SeoInvalidArgumentException::emptyField('name');
        }
        if ($this->url !== null && BlankText::isBlank($this->url)) {
            throw SeoInvalidArgumentException::emptyField('url');
        }
        if ($this->url !== null && !HttpUrlValidator::isValid(BlankText::trimUrl($this->url))) {
            throw SeoInvalidArgumentException::invalidUrl($this->url, field: 'url');
        }
        if ($this->position < 1) {
            throw SeoInvalidArgumentException::invalidId('position');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $item = [
            '@type' => 'ListItem',
            'position' => $this->position,
            'name' => trim($this->name),
        ];
        if ($this->url !== null) {
            $item['item'] = BlankText::trimUrl($this->url);
        }

        return $item;
    }
}
