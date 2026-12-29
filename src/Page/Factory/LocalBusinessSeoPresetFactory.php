<?php

declare(strict_types=1);

namespace Maatify\Seo\Page\Factory;

use Maatify\Seo\Common\Service\BlankText;
use Maatify\Seo\Exception\SeoInvalidArgumentException;
use Maatify\Seo\JsonLd\Builder\ContactPageJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\LocalBusinessJsonLdBuilder;
use Maatify\Seo\JsonLd\Builder\ServiceJsonLdBuilder;
use Maatify\Seo\JsonLd\DTO\JsonLdSchemaDTO;
use Maatify\Seo\Page\DTO\SeoPagePresetOutputDTO;

/** Page presets for a local business: home, location, service, and contact pages. SeoPagePresetFactory lists the options. */
final class LocalBusinessSeoPresetFactory
{
    /**
     * Builds the home page of a business, with a WebSite and a LocalBusiness schema.
     *
     * $business needs `name`, and one of `address` (an array), `telephone`, `email`, or a canonical URL in the options. It can have `logo` and
     * `priceRange`. Any other key is ignored.
     *
     * @param array<string, mixed> $business
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function businessHome(string $title, ?string $description, array $business, array $options = []): SeoPagePresetOutputDTO
    {
        return SeoPagePresetFactory::home($title, $description, self::withBusinessSchema($business, $options, $description));
    }

    /**
     * Builds the page of one location, with a WebPage and a LocalBusiness schema. $business is the same as in businessHome().
     *
     * @param array<string, mixed> $business
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function locationPage(string $title, ?string $description, array $business, array $options = []): SeoPagePresetOutputDTO
    {
        return SeoPagePresetFactory::generic($title, $description, self::withBusinessSchema($business, $options, $description));
    }

    /**
     * Builds the page of one service, with a WebPage, a LocalBusiness, and a Service schema.
     *
     * $service needs `name`, and can have `serviceType` and `areaServed` (a name, or an array of Schema.org properties). $business is the same as in
     * businessHome().
     *
     * @param array<string, mixed> $service
     * @param array<string, mixed> $business
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong
     */
    public static function servicePage(string $title, ?string $description, array $service, array $business, array $options = []): SeoPagePresetOutputDTO
    {
        $businessName = DomainSeoPresetFactoryHelper::requireString($business, 'name', 'business.name');
        $service = DomainSeoPresetFactoryHelper::withoutNullRecords($service, 'areaServed');
        $serviceName = DomainSeoPresetFactoryHelper::requireString($service, 'name', 'service.name');
        $builder = (new ServiceJsonLdBuilder())->setName($serviceName)->setProvider($businessName);

        if ($description !== null && !BlankText::isBlank($description)) {
            $builder->setDescription($description);
        }

        if (array_key_exists('serviceType', $service)) {
            $builder->setServiceType(DomainSeoPresetFactoryHelper::expectString($service['serviceType'], 'service.serviceType'));
        }

        if (array_key_exists('areaServed', $service)) {
            $areaServed = is_array($service['areaServed'])
                ? DomainSeoPresetFactoryHelper::associativeArray($service['areaServed'], 'service.areaServed', 'a string or an associative array')
                : DomainSeoPresetFactoryHelper::expectString($service['areaServed'], 'service.areaServed', 'a string or an associative array');

            $builder->setAreaServed($areaServed);
        }

        $options = self::withBusinessSchema($business, $options, null);
        $options = DomainSeoPresetFactoryHelper::appendExtraSchema($options, new JsonLdSchemaDTO($builder->toArray()));

        return SeoPagePresetFactory::generic($title, $description, $options);
    }

    /**
     * Builds a contact page, with a WebPage, a LocalBusiness, and a ContactPage schema.
     *
     * $contact can have `contactType`, such as `customer service`. $business is the same as in businessHome().
     *
     * @param array<string, mixed> $business
     * @param array<string, mixed> $contact
     * @param array<string, mixed> $options
     * @throws SeoInvalidArgumentException when a value is missing or wrong, or $contact holds an option such as `canonicalUrl` and $options is empty
     */
    public static function contactPage(string $title, ?string $description, array $business, array $contact = [], array $options = []): SeoPagePresetOutputDTO
    {
        DomainSeoPresetFactoryHelper::refuseOptionsAsData($contact, $options, 'contact');
        $contact = DomainSeoPresetFactoryHelper::withoutNull($contact);
        $page = (new ContactPageJsonLdBuilder())->setName($title);
        $canonical = DomainSeoPresetFactoryHelper::canonicalFromOptions($options);

        if ($canonical !== null) {
            $page->setUrl($canonical);
        }

        if ($description !== null && !BlankText::isBlank($description)) {
            $page->setDescription($description);
        }

        if (array_key_exists('contactType', $contact)) {
            $page->setContactPoint(DomainSeoPresetFactoryHelper::expectString($contact['contactType'], 'contact.contactType'));
        }

        $options = self::withBusinessSchema($business, $options, $description);
        $options = DomainSeoPresetFactoryHelper::appendExtraSchema($options, new JsonLdSchemaDTO($page->toArray()));

        return SeoPagePresetFactory::generic($title, $description, $options);
    }

    /**
     * Adds the LocalBusiness schema to the options. It throws when the business has no address, telephone, or email, and the options have no
     * canonical URL.
     *
     * @param array<string, mixed> $business
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private static function withBusinessSchema(array $business, array $options, ?string $description): array
    {
        $business = DomainSeoPresetFactoryHelper::withoutNullRecords($business, 'address');
        $name = DomainSeoPresetFactoryHelper::requireString($business, 'name', 'business.name');
        $canonical = DomainSeoPresetFactoryHelper::canonicalFromOptions($options);
        $builder = (new LocalBusinessJsonLdBuilder())->setName($name);

        if ($canonical !== null) {
            $builder->setUrl($canonical);
        }

        if ($description !== null && !BlankText::isBlank($description)) {
            $builder->setDescription($description);
        }

        if (array_key_exists('telephone', $business)) {
            $builder->setTelephone(DomainSeoPresetFactoryHelper::expectString($business['telephone'], 'business.telephone'));
        }

        if (array_key_exists('email', $business)) {
            $builder->setEmail(DomainSeoPresetFactoryHelper::expectString($business['email'], 'business.email'));
        }

        if (array_key_exists('logo', $business)) {
            $builder->setLogo(DomainSeoPresetFactoryHelper::expectImageUrl($business['logo'], 'business.logo'));
        }

        if (array_key_exists('priceRange', $business)) {
            $builder->setPriceRange(DomainSeoPresetFactoryHelper::expectString($business['priceRange'], 'business.priceRange'));
        }

        if (array_key_exists('address', $business)) {
            $builder->setAddress(DomainSeoPresetFactoryHelper::associativeArray($business['address'], 'business.address'));
        }

        if ($canonical === null && !array_key_exists('address', $business) && !array_key_exists('telephone', $business) && !array_key_exists('email', $business)) {
            throw SeoInvalidArgumentException::emptyField('business.address, business.telephone, business.email, or the canonicalUrl option');
        }

        return DomainSeoPresetFactoryHelper::appendExtraSchema($options, new JsonLdSchemaDTO($builder->toArray()));
    }
}
