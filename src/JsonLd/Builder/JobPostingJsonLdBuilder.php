<?php

declare(strict_types=1);

namespace Maatify\Seo\JsonLd\Builder;

use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\Concerns\HasTypedValueNormalization;

/** Builds a JobPosting, with its employer, location, and salary. */
final class JobPostingJsonLdBuilder extends AbstractJsonLdBuilder
{
    use HasTypedValueNormalization;

    public function __construct()
    {
        parent::__construct([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
        ]);
    }

    public function setTitle(string $title): static
    {
        return $this->set('title', $title);
    }
    public function setDescription(string $description): static
    {
        return $this->set('description', $description);
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setDatePosted(string $datePosted): static
    {
        return $this->set('datePosted', $datePosted);
    }
    /** A date, or a date and time, in ISO 8601 format, such as `2026-01-31` or `2026-01-31T09:00:00+02:00`. The text is not checked. */
    public function setValidThrough(string $validThrough): static
    {
        return $this->set('validThrough', $validThrough);
    }
    /**
     * @param string|array<int, string> $employmentType
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setEmploymentType(string|array $employmentType): static
    {
        return $this->set('employmentType', $this->requireTexts($employmentType, 'employmentType'));
    }
    /**
     * Text becomes an `Organization` with that name. `Organization` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $hiringOrganization
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setHiringOrganization(string|array|JsonLdBuilderInterface $hiringOrganization): static
    {
        return $this->set('hiringOrganization', $this->normalizeTypedValues($hiringOrganization, 'Organization'));
    }
    /**
     * Text becomes a `Place` with that name. `Place` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $jobLocation
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setJobLocation(string|array|JsonLdBuilderInterface $jobLocation): static
    {
        return $this->set('jobLocation', $this->normalizeTypedValues($jobLocation, 'Place'));
    }
    /**
     * `MonetaryAmount` is the default type of an array.
     *
     * @param array<string, mixed>|list<mixed>|JsonLdBuilderInterface $baseSalary
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setBaseSalary(array|JsonLdBuilderInterface $baseSalary): static
    {
        return $this->set('baseSalary', $this->normalizeTypedValues($baseSalary, 'MonetaryAmount'));
    }
    /**
     * Text becomes a `Country` with that name. `Country` is also the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $requirements
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setApplicantLocationRequirements(string|array|JsonLdBuilderInterface $requirements): static
    {
        return $this->set('applicantLocationRequirements', $this->normalizeTypedValues($requirements, 'Country'));
    }
    /** Use `TELECOMMUTE` for a job that is fully remote. The text is not checked. */
    public function setJobLocationType(string $jobLocationType): static
    {
        return $this->set('jobLocationType', $jobLocationType);
    }
    public function setDirectApply(bool $directApply): static
    {
        return $this->set('directApply', $directApply);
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
     * Text stays text. `EducationalOccupationalCredential` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $educationRequirements
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setEducationRequirements(string|array|JsonLdBuilderInterface $educationRequirements): static
    {
        return $this->set('educationRequirements', $this->typeNodesAndKeepText($educationRequirements, 'EducationalOccupationalCredential'));
    }

    /**
     * Text stays text. `OccupationalExperienceRequirements` is the default type of an array.
     *
     * @param string|array<string, mixed>|list<mixed>|JsonLdBuilderInterface $experienceRequirements
     * @throws SeoInvalidArgumentException When a list holds null, a boolean, or an unsupported object.
     */
    public function setExperienceRequirements(string|array|JsonLdBuilderInterface $experienceRequirements): static
    {
        return $this->set('experienceRequirements', $this->typeNodesAndKeepText($experienceRequirements, 'OccupationalExperienceRequirements'));
    }

    public function setExperienceInPlaceOfEducation(bool $experienceInPlaceOfEducation): static
    {
        return $this->set('experienceInPlaceOfEducation', $experienceInPlaceOfEducation);
    }
}
