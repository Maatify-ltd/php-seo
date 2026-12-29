<?php

declare(strict_types=1);

namespace Maatify\Seo\Common\Service;

use Maatify\Seo\Exception\SeoConfigurationException;
use PDO;

/**
 * Refuses a PDO connection with settings that the repositories cannot work with.
 *
 * @internal
 */
final class PdoSettings
{
    /**
     * Requires PDO::ERRMODE_EXCEPTION, and refuses PDO::CASE_UPPER and PDO::NULL_TO_STRING.
     *
     * In the other error modes a failed statement only returns false, so a repository would report success or an empty result.
     * With column names in upper case, it would not find the values of a row. With NULL read as an empty text, every record
     * would look deleted.
     *
     * @throws SeoConfigurationException when the connection has another setting
     */
    public static function requireSupported(PDO $pdo): void
    {
        if ($pdo->getAttribute(PDO::ATTR_ERRMODE) !== PDO::ERRMODE_EXCEPTION) {
            throw SeoConfigurationException::pdoExceptionsRequired();
        }
        if ($pdo->getAttribute(PDO::ATTR_CASE) === PDO::CASE_UPPER) {
            throw SeoConfigurationException::pdoUpperCaseColumns();
        }
        if ($pdo->getAttribute(PDO::ATTR_ORACLE_NULLS) === PDO::NULL_TO_STRING) {
            throw SeoConfigurationException::pdoNullsAsText();
        }
    }
}
