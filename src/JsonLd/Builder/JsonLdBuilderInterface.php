<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\JsonLd\Exception\JsonLdBuildException;

/** A builder of one JSON-LD node. `set()` adds any property that has no setter of its own. */
interface JsonLdBuilderInterface
{
    /**
     * Sets any property, and replaces its value. The value gets no check and no default type, which some setters add. A list with gaps
     * in its keys gets new keys.
     */
    public function set(string $key, mixed $value): static;

    /** Removes a property. Nothing happens when it is not set. */
    public function remove(string $key): static;

    /** Whether the property was set, also to null. */
    public function has(string $key): bool;

    /** Returns the stored value, or null. A setter may store another form, such as a Schema.org URL. */
    public function get(string $key): mixed;

    /**
     * Returns the properties with every nested builder as an array, without the `@context` of the nested builder.
     *
     * @return array<string, mixed>
     * @throws JsonLdBuildException When the schema contains itself or has too many levels.
     */
    public function toArray(): array;

    /**
     * Returns plain JSON. For a `<script>` tag that is safe inside HTML, use JsonLdScriptRenderer.
     *
     * @param int $flags flags of json_encode()
     * @throws JsonLdBuildException When the schema contains itself, has too many levels, or holds a value that JSON cannot represent, such as text that is not valid UTF-8.
     */
    public function toJson(int $flags = 0): string;
}
