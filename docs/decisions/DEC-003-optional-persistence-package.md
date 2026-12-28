# DEC-003: PHP 8.4 and the Optional Persistence Package

- **Decision ID:** DEC-003
- **Status:** ACTIVE
- **Date:** 2026-12-29
- **Decision Authority:** Project Owner
- **Scope / Concern:** the minimum PHP version, and the pages of the admin lists
- **Canonical Contract / Current Owner:** `SEO_PACKAGE_REFERENCE.md`, sections "Package identity and requirements" and "Operational read and reporting"

## Context

The redirect list returned every record at once. Package Building Standard section 11 requires pages for such a list, and requires `maatify/php-persistence` for the mechanics of the pages. That package needs PHP 8.4 and `ext-pdo_mysql`. It has a proprietary license, which is free of charge but needs a written authorization before use. `maatify/php-seo` is open source under the MIT License, and most of it works without a database.

## Decision

1. The minimum PHP version is 8.4.
2. The lists use `maatify/php-persistence` and have no pagination code of their own.
3. The package is optional, under Composer Package Standard section 15.4. It is in `suggest` and `require-dev`, not in `require`.
4. The lists have their own contracts, `AdminRedirectListRepositoryInterface` and `AdminSeoOverrideListRepositoryInterface`, without a type of the other package. A Host can implement them.
5. The included implementations throw `SeoConfigurationException` when the package is missing. `SeoBindings::all()` does not create them.
6. The supported versions are `^1.0`. Version 1.0.0 needs PHP 8.4.27, or 8.5.12 in the 8.5 line, so on an older patch Composer installs 1.1 or later. The lowest-dependency jobs of CI resolve for PHP 8.4.0 (`config.platform.php`) and therefore verify 1.1.0. Version 1.0.0 passed the MySQL integration test and PHPStan on 2026-12-29.

## Rationale

- A mandatory dependency would make every user of an MIT package ask for a second license, also those who only write meta tags.
- Pagination code in this package would duplicate the shared package.

## Consequences

- A Host that wants the included lists installs `maatify/php-persistence` and accepts its license.
- CI verifies both cases: a consumer without the package and one with it.
