<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder\Concerns;

use Maatify\Seo\Common\Service\BlankText;

/** Writes a postal address from its parts. */
trait HasPostalAddress
{
    /** Leaves out blank parts. Without any part, it removes the address, because an empty one says nothing. */
    public function setPostalAddress(
        ?string $streetAddress = null,
        ?string $addressLocality = null,
        ?string $addressRegion = null,
        ?string $postalCode = null,
        ?string $addressCountry = null,
    ): static {
        $parts = array_filter(
            compact('streetAddress', 'addressLocality', 'addressRegion', 'postalCode', 'addressCountry'),
            static fn(?string $part): bool => $part !== null && !BlankText::isBlank($part),
        );

        return $parts === [] ? $this->remove('address') : $this->setAddress(['@type' => 'PostalAddress', ...$parts]);
    }
}
