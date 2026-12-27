<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Page\Builder\FluentSeoBuilder;
use Maatify\Seo\Page\DTO\SeoHeadHtmlDTO;
use Maatify\Seo\Page\DTO\SeoPagePayloadDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;

/** @internal Reads the metadata and schemas out of the page objects of the package. */
final class PageMetadataReader
{
    /**
     * Returns any other array or object as it is.
     *
     * @param array<string, mixed>|object $meta
     * @return array<string, mixed>|object
     */
    public static function read(array|object $meta): array|object
    {
        if ($meta instanceof SeoHeadHtmlDTO) {
            throw SeoInvalidArgumentException::invalidValue('meta', 'SeoHeadHtmlDTO holds rendered HTML. Pass the FluentSeoBuilder, SeoPagePresetOutputDTO, SeoPagePayloadDTO, or MetaTagsDTO instead.');
        }

        if ($meta instanceof FluentSeoBuilder) {
            try {
                $meta = $meta->buildPayload();
            } catch (SeoInvalidArgumentException) {
                // Only a missing title stops the builder. A blank one lets the validator report it with the other issues.
                $meta = (clone $meta)->title(' ')->buildPayload();
            }
        }

        if (!$meta instanceof SeoPagePayloadDTO && !$meta instanceof SeoPagePresetOutputDTO) {
            return $meta;
        }

        /** @var array<string, mixed> $values */
        $values = get_object_vars($meta->metaTags);
        /** @var list<JsonLdSchemaDTO> $schemas */
        $schemas = array_values($meta->schemas);

        return $schemas === [] ? $values : $values + ['schemas' => $schemas];
    }
}
