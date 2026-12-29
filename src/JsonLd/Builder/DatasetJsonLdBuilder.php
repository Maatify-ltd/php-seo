<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a Dataset, with its downloads, license, and coverage. */
final class DatasetJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'Dataset',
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
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /**
     * Text becomes a `Person` with that name. `Person` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $creator
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setCreator(string|array|JsonLdBuilderInterface $creator): static
    {
        return $this->set('creator', $this->normalizeTypedValues($creator, 'Person'));
    }
    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $publisher
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setPublisher(string|array|JsonLdBuilderInterface $publisher): static
    {
        return $this->set('publisher', $this->normalizeTypedValues($publisher, 'Organization'));
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDatePublished(string $datePublished): static
    {
        return $this->set('datePublished', $datePublished);
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDateModified(string $dateModified): static
    {
        return $this->set('dateModified', $dateModified);
    }
    /**
     * Text stays text. `CreativeWork` is the default type of an array.
     *
     * @param string|array<string, mixed>|JsonLdBuilderInterface $license
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setLicense(string|array|JsonLdBuilderInterface $license): static
    {
        return $this->set('license', $this->typeNodesAndKeepText($license, 'CreativeWork'));
    }
    /**
     * @param string|array<int, string> $keywords
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setKeywords(string|array $keywords): static
    {
        return $this->set('keywords', $this->requireTexts($keywords, 'keywords'));
    }
    /**
     * Replaces the downloads. `DataDownload` is the default type of an array.
     *
     * @param array<string, mixed>|list<array<string, mixed>|JsonLdBuilderInterface>|JsonLdBuilderInterface $distribution
     * @throws SeoInvalidArgumentException When an item of a list is not an array or a builder. For a URL, pass an array with `contentUrl`.
     */
    public function setDistribution(array|JsonLdBuilderInterface $distribution): static
    {
        if ($distribution instanceof JsonLdBuilderInterface) {
            return $this->set('distribution', $distribution);
        }

        $distribution = $this->reindexList($distribution);
        if (!array_is_list($distribution)) {
            /** @var array<string, mixed> $distributionObject */
            $distributionObject = $distribution;

            return $this->set('distribution', $this->normalizeTypedValues($distributionObject, 'DataDownload'));
        }

        /** @var list<array<string, mixed>|JsonLdBuilderInterface> $normalizedDistribution */
        $normalizedDistribution = [];
        foreach ($this->requireItems($distribution, 'distribution') as $distributionItem) {
            if (is_string($distributionItem)) {
                throw SeoInvalidArgumentException::invalidValue('distribution', 'Expected a list of arrays and builders, string given.');
            }
            $normalizedDistribution[] = $this->normalizeDistribution($distributionItem);
        }

        return $this->set('distribution', $normalizedDistribution);
    }
    /**
     * Adds one download. `DataDownload` is the default type of an array.
     *
     * @param array<string, mixed>|JsonLdBuilderInterface $distribution
     */
    public function addDistribution(array|JsonLdBuilderInterface $distribution): static
    {
        return $this->appendValue('distribution', $this->normalizeDistribution($distribution));
    }
    /**
     * Text becomes a `Place` with that name. `Place` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $spatialCoverage
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSpatialCoverage(string|array|JsonLdBuilderInterface $spatialCoverage): static
    {
        return $this->set('spatialCoverage', $this->normalizeTypedValues($spatialCoverage, 'Place'));
    }
    /** A date, or a period in ISO 8601 format, such as `2020-01-01/2020-12-31`. The text is not checked. */
    public function setTemporalCoverage(string $temporalCoverage): static
    {
        return $this->set('temporalCoverage', $temporalCoverage);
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
     * Text stays text. `CreativeWork` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $citation
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setCitation(string|array|JsonLdBuilderInterface $citation): static
    {
        return $this->set('citation', $this->typeNodesAndKeepText($citation, 'CreativeWork'));
    }

    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $funder
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setFunder(string|array|JsonLdBuilderInterface $funder): static
    {
        return $this->set('funder', $this->normalizeTypedValues($funder, 'Organization'));
    }

    /**
     * Text stays text. `Dataset` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hasPart
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setHasPart(string|array|JsonLdBuilderInterface $hasPart): static
    {
        return $this->set('hasPart', $this->typeNodesAndKeepText($hasPart, 'Dataset'));
    }

    /**
     * Text stays text. `Dataset` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $isPartOf
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setIsPartOf(string|array|JsonLdBuilderInterface $isPartOf): static
    {
        return $this->set('isPartOf', $this->typeNodesAndKeepText($isPartOf, 'Dataset'));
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

    public function setIsAccessibleForFree(bool $isAccessibleForFree): static
    {
        return $this->set('isAccessibleForFree', $isAccessibleForFree);
    }

    /**
     * @param string|array<int, string> $measurementTechnique
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setMeasurementTechnique(string|array $measurementTechnique): static
    {
        return $this->set('measurementTechnique', $this->requireTexts($measurementTechnique, 'measurementTechnique'));
    }

    /**
     * @param string|array<int, string> $sameAs
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setSameAs(string|array $sameAs): static
    {
        return $this->set('sameAs', $this->requireTexts($sameAs, 'sameAs'));
    }

    /**
     * Text stays text. `PropertyValue` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $variableMeasured
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setVariableMeasured(string|array|JsonLdBuilderInterface $variableMeasured): static
    {
        return $this->set('variableMeasured', $this->typeNodesAndKeepText($variableMeasured, 'PropertyValue'));
    }

    public function setVersion(int|float|string $version): static
    {
        return $this->set('version', $version);
    }

    /**
     * `DataCatalog` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $includedInDataCatalog
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setIncludedInDataCatalog(array|JsonLdBuilderInterface $includedInDataCatalog): static
    {
        return $this->set('includedInDataCatalog', $this->normalizeTypedValues($includedInDataCatalog, 'DataCatalog'));
    }

    /**
     * @param array<string, mixed>|JsonLdBuilderInterface $distribution
     * @return array<string, mixed>|JsonLdBuilderInterface
     */
    private function normalizeDistribution(array|JsonLdBuilderInterface $distribution): array|JsonLdBuilderInterface
    {
        return $this->defaultTypedValue($distribution, 'DataDownload');
    }
}
