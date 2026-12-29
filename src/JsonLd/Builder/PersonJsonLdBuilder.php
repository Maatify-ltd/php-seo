<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasPostalAddress;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a Person, such as an author or the owner of a profile. */
final class PersonJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasPostalAddress;
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Person',
        ]);
    }

    public function setName(string $name): static
    {
        return $this->set('name', $name);
    }

    public function setUrl(string $url): static
    {
        return $this->set('url', $url);
    }

    /**
     * @param string|array<string, mixed>|list<string|array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $image URLs, or `ImageObject` nodes
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setImage(string|array|JsonLdBuilderInterface $image): static
    {
        return $this->set('image', $this->typeNodesAndKeepText($image, 'ImageObject'));
    }

    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }

    public function setJobTitle(string $jobTitle): static
    {
        return $this->set('jobTitle', $jobTitle);
    }

    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $worksFor
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setWorksFor(string|array|JsonLdBuilderInterface $worksFor): static
    {
        return $this->set('worksFor', $this->normalizeTypedValues($worksFor, 'Organization'));
    }

    /**
     * @param array<int, string> $sameAs
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSameAs(array $sameAs): static
    {
        return $this->set('sameAs', $this->requireTexts($sameAs, 'sameAs'));
    }

    public function addSameAs(string $url): static
    {
        return $this->appendValue('sameAs', $url);
    }

    public function setEmail(string $email): static
    {
        return $this->set('email', $email);
    }

    public function setTelephone(string $telephone): static
    {
        return $this->set('telephone', $telephone);
    }

    /**
     * `PostalAddress` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $address
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAddress(array|JsonLdBuilderInterface $address): static
    {
        return $this->set('address', $this->normalizeTypedValues($address, 'PostalAddress'));
    }

    /**
     * @param string|array<int, string> $alternateName
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAlternateName(string|array $alternateName): static
    {
        return $this->set('alternateName', $this->requireTexts($alternateName, 'alternateName'));
    }

    /**
     * Text stays text. `PropertyValue` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $identifier
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setIdentifier(string|array|JsonLdBuilderInterface $identifier): static
    {
        return $this->set('identifier', $this->typeNodesAndKeepText($identifier, 'PropertyValue'));
    }

    /**
     * `InteractionCounter` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $interactionStatistic
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setInteractionStatistic(array|JsonLdBuilderInterface $interactionStatistic): static
    {
        return $this->set('interactionStatistic', $this->normalizeTypedValues($interactionStatistic, 'InteractionCounter'));
    }

    /**
     * `InteractionCounter` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $agentInteractionStatistic
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setAgentInteractionStatistic(array|JsonLdBuilderInterface $agentInteractionStatistic): static
    {
        return $this->set('agentInteractionStatistic', $this->normalizeTypedValues($agentInteractionStatistic, 'InteractionCounter'));
    }
}
