<?php

declare(strict_types=1);

namespace Maatify\Seo\Validation\Service;

use Maatify\Seo\Social\Builder\OpenGraphBuilder;
use Maatify\Seo\Social\Builder\TwitterCardBuilder;
use Maatify\Seo\Social\ValueObject\SocialImage;

/** @internal Reads the social builders of the package, and the tags that their toArray() returns, as named values. */
final class SocialTagReader
{
    /**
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
            $readable = self::readValue($value);
            if ($readable !== $value) {
                $changed[$name] = $readable;
            }
        }

        return $changed === [] ? $meta : [...$values, ...$changed];
    }

    /** @return list<array<string, mixed>> the images in a list of tags, each with its URL as `url` and its other values, such as `alt` */
    public static function images(mixed $tags): array
    {
        $images = [];
        foreach (self::isTagList($tags) ? $tags : [] as $tag) {
            if (preg_match('/\A(?:og|twitter):image(?::(url|secure_url|alt|width|height|type))?\z/', $tag['name'], $parts) !== 1) {
                continue;
            }

            $key = $parts[1] ?? 'url';
            $last = array_key_last($images);
            if ($last === null || $tag['name'] === 'og:image' || ($key === 'url' && isset($images[$last]['url']))) {
                $images[] = [$key => $tag['content']];
            } else {
                $images[$last][$key] = $tag['content'];
            }
        }

        return $images;
    }

    private static function readValue(mixed $value): mixed
    {
        if ($value instanceof SocialImage) {
            return $value->toArray();
        }

        $value = $value instanceof OpenGraphBuilder || $value instanceof TwitterCardBuilder ? $value->toArray() : $value;
        if (self::isTagList($value)) {
            $values = [];
            foreach ($value as $tag) {
                if (preg_match('/\A(?:og|twitter):image(?::|\z)/', $tag['name']) !== 1) {
                    $values[$tag['name']] ??= $tag['content'];
                }
            }

            $images = self::images($value);

            return $images === [] ? $values : [...$values, 'image' => $images];
        }

        return is_array($value) ? array_map(self::readValue(...), $value) : $value;
    }

    /** @phpstan-assert-if-true non-empty-list<array{name: string, content: mixed}> $value */
    private static function isTagList(mixed $value): bool
    {
        if (!is_array($value) || $value === [] || !array_is_list($value)) {
            return false;
        }

        foreach ($value as $tag) {
            if (!is_array($tag) || !is_string($tag['name'] ?? null) || !array_key_exists('content', $tag)) {
                return false;
            }
        }

        return true;
    }
}
