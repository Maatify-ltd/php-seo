<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

/** A builder of one JSON-LD node. `set()` adds any property that has no setter of its own. */
interface JsonLdBuilderInterface
{
    /** Sets any property, and replaces its value. The value is not checked, unlike in the setters of the builder. */
    public function set(string $key, mixed $value): static;

    /** Removes a property. Nothing happens when it is not set. */
    public function remove(string $key): static;

    /** Whether the property was set, also to null. */
    public function has(string $key): bool;

    /** Returns the stored value, or null. A setter may store another form, such as a Schema.org URL. */
    public function get(string $key): mixed;

    /** @return array<string, mixed> */
    public function toArray(): array;

    /** Returns plain JSON. For a `<script>` tag that is safe inside HTML, use JsonLdScriptRenderer. */
    public function toJson(int $flags = 0): string;
}
