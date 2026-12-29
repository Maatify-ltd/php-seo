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
    /** A zero-width space, which no page uses as its title. */
    private const NO_TITLE = "\u{200B}";

    /**
     * Returns the meta tag values and schemas of a builder, payload, or preset result as one array. Any other array or object
     * is returned as it is, except its social builders and images, which become arrays. A builder without a title gives an
     * empty title.
     *
     * @param array<string, mixed>|object $meta
     * @return array<string, mixed>|object
     * @throws SeoInvalidArgumentException When $meta is a SeoHeadHtmlDTO.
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
                // Only a missing title stops the builder. The mark lets the validator report it with the other issues.
                $meta = (clone $meta)->title(self::NO_TITLE)->buildPayload();
            }
        }

        if (!$meta instanceof SeoPagePayloadDTO && !$meta instanceof SeoPagePresetOutputDTO) {
            return SocialTagReader::read($meta);
        }

        /** @var array<string, mixed> $values */
        $values = array_map(static fn(mixed $value): mixed => $value === self::NO_TITLE ? '' : $value, get_object_vars($meta->metaTags));
        /** @var list<JsonLdSchemaDTO> $schemas */
        $schemas = array_values($meta->schemas);

        return $schemas === [] ? $values : $values + ['schemas' => $schemas];
    }
}
