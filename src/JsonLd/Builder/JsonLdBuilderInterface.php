<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

/** A builder of one JSON-LD node. `set()` adds any property that has no setter of its own. */
interface JsonLdBuilderInterface
{
    public function set(string $key, mixed $value): static;

    /** Removes a property. Nothing happens when it is not set. */
    public function remove(string $key): static;

    public function has(string $key): bool;

    /** Returns the stored value, or null. A setter may store another form, such as a Schema.org URL. */
    public function get(string $key): mixed;

    /** @return array<string, mixed> */
    public function toArray(): array;

    /** Returns plain JSON. For a `<script>` tag that is safe inside HTML, use JsonLdScriptRenderer. */
    public function toJson(int $flags = 0): string;
}
