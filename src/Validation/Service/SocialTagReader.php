<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\Builder\SocialPreviewBuilder;
use Maatify\Seo\Social\Builder\TwitterCardBuilder;
use Maatify\Seo\Social\ValueObject\SocialImage;
use Maatify\Seo\Social\ValueObject\SocialMetaCollection;
use Maatify\Seo\Social\ValueObject\SocialMetaRenderOutput;
use Maatify\Seo\Social\ValueObject\SocialMetaTag;

/** @internal Reads the social builders of the package, and a set of tags in any of its forms, as named values. */
final class SocialTagReader
{
    /**
     * Returns $meta itself when it has no social builder, image object, or list of tags. Otherwise returns an array of its
     * values, also for an object.
     *
     * @param array<string, mixed>|object $meta
     * @return array<string, mixed>|object
     */
    public static function read(array|object $meta): array|object
    {
        /** @var array<string, mixed> $values */
        $values = is_array($meta) ? $meta : get_object_vars($meta);
        $changed = [];
        foreach (['openGraph', 'og', 'twitter', 'openGraphImage', 'open_graph_image', 'twitterImage', 'twitter_image'] as $name) {
            $value = $values[$name] ?? null;
            // A set of tags can hold those of both networks, as SocialPreviewBuilder returns.
            $readable = self::readValue($value, str_starts_with($name, 'twitter') ? 'twitter' : 'og');
            if ($readable !== $value) {
                $changed[$name] = $readable;
            }
        }

        return $changed === [] ? $meta : [...$values, ...$changed];
    }

    /**
     * @param string $network `og` or `twitter`
     * @return list<array<string, mixed>> the images in a list of tags, each with its URL as `url` and its other values, such as `alt`
     */
    public static function images(mixed $tags, string $network): array
    {
        $images = [];
        foreach (self::tags($tags) ?? [] as [$name, $content]) {
            // X used this name before.
            $name = $name === 'twitter:image:src' ? 'twitter:image' : $name;
            if (preg_match("/\\A{$network}:image(?::(url|secure_url|alt|width|height|type))?\\z/", $name, $parts) !== 1) {
                continue;
            }

            $key = $parts[1] ?? 'url';
            $last = array_key_last($images);
            // `og:image:url` is another name of `og:image`, so both can name one image.
            if ($name === 'og:image:url' && $last !== null && ($images[$last]['url'] ?? null) === $content) {
                continue;
            }

            if ($last === null || $name === 'og:image' || ($key === 'url' && isset($images[$last]['url']))) {
                $images[] = [$key => $content];
            } else {
                $images[$last][$key] = $content;
            }
        }

        return $images;
    }

    /** @return list<mixed> the values of `og:locale` and `og:locale:alternate` in a list of tags */
    public static function locales(mixed $tags): array
    {
        return array_column(array_filter(self::tags($tags) ?? [], static fn(array $tag): bool => in_array($tag[0], ['og:locale', 'og:locale:alternate'], true)), 1);
    }

    private static function readValue(mixed $value, string $network): mixed
    {
        if ($value instanceof SocialImage) {
            return $value->toArray();
        }

        $tags = self::tags($value);
        if ($tags === null) {
            return is_array($value) ? array_map(static fn(mixed $item): mixed => self::readValue($item, $network), $value) : $value;
        }

        $values = [];
        foreach ($tags as [$name, $content]) {
            if ($name === 'og:locale:alternate') {
                $values[$name] = [...(is_array($values[$name] ?? null) ? $values[$name] : []), $content];
            } elseif (preg_match('/\A(?:og|twitter):image(?::|\z)/', $name) !== 1) {
                $values[$name] ??= $content;
            }
        }

        $images = self::images($value, $network);

        return $images === [] ? $values : [...$values, 'image' => $images];
    }

    /** @return list<array{string, mixed}>|null the name and the content of each tag, or null when the value is not a set of tags */
    private static function tags(mixed $value): ?array
    {
        if ($value instanceof OpenGraphBuilder || $value instanceof TwitterCardBuilder || $value instanceof SocialPreviewBuilder || $value instanceof SocialMetaCollection || $value instanceof SocialMetaRenderOutput) {
            $value = $value->toArray();
        } elseif (!is_array($value) || $value === [] || !array_is_list($value)) {
            return null;
        }

        $tags = [];
        foreach ($value as $tag) {
            $tag = $tag instanceof SocialMetaTag ? $tag->toArray() : $tag;
            $name = is_array($tag) ? $tag['name'] ?? $tag['property'] ?? null : null;
            if (!is_array($tag) || !is_string($name) || !array_key_exists('content', $tag)) {
                return null;
            }

            $tags[] = [$name, $tag['content']];
        }

        return $tags;
    }
}
