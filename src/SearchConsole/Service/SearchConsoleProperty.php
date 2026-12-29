<?php

declare(strict_types=1);

namespace Maatify\Seo\SearchConsole\Service;

use Maatify\Seo\Common\Service\HttpUrlValidator;
use Maatify\Seo\SearchConsole\Exception\SearchConsoleInvalidRequestException;

/**
 * Checks the shape of a Search Console property.
 *
 * @internal
 */
final class SearchConsoleProperty
{
    /**
     * Accepts an absolute HTTP or HTTPS URL with a slash at its end, or `sc-domain:` and an ASCII host.
     *
     * @throws SearchConsoleInvalidRequestException when the property has another form
     */
    public static function validate(string $siteUrl): void
    {
        if ($siteUrl === '') {
            throw SearchConsoleInvalidRequestException::forField('siteUrl', 'a Search Console property is required');
        }

        if (preg_match('/\Asc-domain:.*[^\x00-\x7F]/is', $siteUrl) === 1) {
            throw SearchConsoleInvalidRequestException::forField(
                'siteUrl',
                'a non-ASCII sc-domain property must be given in its Punycode (xn--) form',
            );
        }

        if (!self::isValidSiteProperty($siteUrl)) {
            throw SearchConsoleInvalidRequestException::forField(
                'siteUrl',
                'a URL-prefix property or sc-domain property is required',
            );
        }
    }

    private static function isValidSiteProperty(string $siteUrl): bool
    {
        if (str_starts_with(strtolower($siteUrl), 'sc-domain:')) {
            $domain = substr($siteUrl, strlen('sc-domain:'));
            return self::isValidHostname($domain);
        }

        return str_ends_with($siteUrl, '/') && HttpUrlValidator::isValid($siteUrl);
    }

    private static function isValidHostname(string $hostname): bool
    {
        if ($hostname === '' || strlen($hostname) > 253) {
            return false;
        }

        $labels = explode('.', $hostname);
        foreach ($labels as $label) {
            if ($label === '' || strlen($label) > 63) {
                return false;
            }

            if (preg_match('/\A[A-Za-z0-9_](?:[A-Za-z0-9_-]*[A-Za-z0-9_])?\z/', $label) !== 1) {
                return false;
            }
        }

        return HttpUrlValidator::isValid('https://' . $hostname);
    }
}
