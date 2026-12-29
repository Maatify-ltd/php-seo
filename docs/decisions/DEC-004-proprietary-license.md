# DEC-004: Maatify Proprietary License

- **Decision ID:** DEC-004
- **Status:** ACTIVE
- **Date:** 2026-12-29
- **Decision Authority:** Project Owner
- **Scope / Concern:** the license of `maatify/php-seo`, from the commit that adds this record to `main`
- **Canonical Contract / Current Owner:** `LICENSE`

## Context

`v1.0.0-rc.1`, `v1.0.0-rc.2`, and every commit of `main` from the first MIT `LICENSE` file until this record have the MIT License. The README also offers the installation of `dev-main`. The other PHP libraries of Maatify mostly use the Maatify Proprietary License, also `maatify/php-persistence`, which this package requires ([DEC-003](DEC-003-php-and-persistence-package.md)). Library Presentation Standard section 25 makes it the default for new libraries, and keeps an existing license until the owner of the repository decides otherwise.

## Decision

1. The package has the Maatify Proprietary License, with the same text as `maatify/php-persistence`.
2. A license is free of charge. Everyone needs a written authorization from Maatify Ltd. before use, and asks support@maatify.dev for it.
3. `composer.json` has the license value `proprietary`, and the README has the badge and the section of the standard.
4. The published versions and these commits keep their files and the MIT License.

## Rationale

- One license for this package and its required package is simpler than two.
- Maatify Ltd. can send security advisories to the register of license holders.

## Consequences

- The package is no longer open source, although its repository is public.
- Everyone can still use that code under the MIT License. This includes most of the work after `v1.0.0-rc.2`.
