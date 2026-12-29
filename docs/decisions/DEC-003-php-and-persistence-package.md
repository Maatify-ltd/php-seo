# DEC-003: PHP 8.4 and the Required Persistence Package

- **Decision ID:** DEC-003
- **Status:** ACTIVE
- **Date:** 2026-12-29
- **Decision Authority:** Project Owner
- **Scope / Concern:** the minimum PHP version, and the dependency on `maatify/php-persistence`
- **Canonical Contract / Current Owner:** `SEO_PACKAGE_REFERENCE.md`, sections "Package identity and requirements" and "Operational read and reporting"

## Context

The redirect list returned every record at once. Package Building Standard section 11 requires pages for such a list, and requires `maatify/php-persistence` for the mechanics of the pages. That package needs PHP 8.4 and `ext-pdo_mysql`. It has a proprietary license, which is free of charge but needs a written authorization before use. Most of `maatify/php-seo` works without a database.

## Decision

1. The minimum PHP version is 8.4.
2. `maatify/php-persistence ^1.0` is a mandatory dependency in `require`. Every installation needs it, and `ext-pdo_mysql` with it.
3. The admin lists use it and have no pagination code of their own. `SeoBindings` creates them with the other admin services.
4. The lists have their own contracts, `AdminRedirectListRepositoryInterface` and `AdminSeoOverrideListRepositoryInterface`, without a type of the other package.
5. This package has the same license terms as the dependency ([DEC-004](DEC-004-proprietary-license.md)).
6. Version 1.0.0 of the dependency needs PHP 8.4.27, or 8.5.12 in the 8.5 line, so on an older patch Composer installs 1.1 or later. The lowest-dependency jobs of CI resolve for PHP 8.4.0 (`config.platform.php`) and therefore verify 1.1.0. Version 1.0.0 passed the MySQL integration test and PHPStan on 2026-12-29.

## Alternative

An optional dependency under Composer Package Standard section 15.4 was possible: only a Host with the included lists would need the second license. The Project Owner chose the mandatory dependency.

## Rationale

- The admin lists work after one installation, without another step or a missing-package error.
- The package follows section 11 without an exception, and the shared package is not duplicated.

## Consequences

- Everyone who uses this package needs the authorization of Maatify Ltd. for `maatify/php-persistence`, also for features without a database.
- A server without `ext-pdo_mysql` cannot install the package.
- The consumer harness of CI reads an admin list after a normal installation.
