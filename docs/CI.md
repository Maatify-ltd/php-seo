# CI operations

CI validates the library against current Composer dependencies, the declared platform, security advisories, PHPStan, PHP syntax, the standalone test suite, and the GitHub Actions workflow syntax.

## Prerequisites

Local parity requires PHP 8.4 or newer with the extensions that [composer.json](../composer.json) requires, plus `dom`, `pdo_mysql`, `pdo_sqlite`, and `simplexml` for the development packages and the tests, Composer 2, Bash, `curl`, `tar`, `rsync`, and either `sha256sum` or `shasum`. Running real persistence Integration or Consumer Verification additionally requires Docker with Compose. The repository does not track `composer.lock`; dependency checks resolve a fresh compatible set.

The development packages include `maatify/php-persistence`, which has a [proprietary license](https://github.com/Maatify-ltd/php-persistence/blob/main/LICENSE). It is free of charge, but you need a written authorization before you use it. Ask support@maatify.dev for it.

## Current dependencies

Run strict metadata validation and resolve the newest compatible dependency set:

```bash
composer validate --strict
composer update --no-interaction --prefer-dist --no-progress
composer check-platform-reqs
```

The current-dependency jobs remove `config.platform.php` from their copy of `composer.json` first, so Composer resolves for the PHP version that really runs. In a clone that you keep, do not commit this change:

```bash
composer config --unset platform.php
```

Run the blocking security audit:

```bash
composer audit --no-interaction --abandoned=fail
```

Then check the PHP syntax, analyze the source, tests, examples, consumer harness, and scripts, and run the maintained standalone suite:

```bash
bash scripts/ci/php-syntax.sh
composer analyse
composer test:standalone
```

`composer test` runs the standalone suite and then the integration suite, which needs Docker.

Check the formatting of PHP files changed since the base branch, including uncommitted and untracked files:

```bash
composer format:check
```

`composer format` applies the same rules. Both use `.php-cs-fixer.php` with the non-risky `@PER-CS3x0` ruleset and compare against local `main`; set `FORMAT_BASE` to use another revision. CI uses the event's base SHA. The check covers whole changed files only, because existing formatting drift is corrected as files are touched rather than through a repository-wide reformat.

## Lowest supported dependencies

Resolve the lowest stable versions allowed by the package constraints, then run the platform, audit, static-analysis, and standalone-test gates:

```bash
composer update \
  --prefer-lowest \
  --prefer-stable \
  --no-interaction \
  --prefer-dist \
  --no-progress

composer check-platform-reqs
composer audit --no-interaction --abandoned=fail
composer analyse
composer test:standalone
```

## Real MySQL persistence Integration

The standalone suite excludes `tests/Integration/*`; the Integration test is a separate, fail-closed gate. It uses a real MySQL server; SQLite, mocks, and fakes are not valid substitutes. One command does everything:

```bash
composer test:integration
```

It runs `scripts/integration/with-mysql.sh`, which:

1. checks that Docker, Compose, and `pdo_mysql` are available;
2. starts the MySQL of `scripts/integration/compose.yml` with a project name and a password for this run only, on a free port of `127.0.0.1`;
3. waits for the health check;
4. sets `MAATIFY_SEO_TEST_DB_DSN`, `MAATIFY_SEO_TEST_DB_USER`, and `MAATIFY_SEO_TEST_DB_PASSWORD`, and runs `scripts/ci/mysql-persistence-integration.sh`;
5. removes the container, the network, and the data, also after a failure or a second Ctrl-C, and fails when something is left.

The data is in memory, so each run starts empty. The runner executes the Integration test twice against the same database; each run creates the shipped schemas, verifies persistence, cleans the two package tables, and checks `information_schema` for residue. Then `scripts/ci/pdo-example.php` runs `examples/pdo-persistence-wiring.php` on the same server. Missing configuration, an unavailable service, or a failing assertion is an error, never a skip.

The server is `mysql:8.4.11`, a reproducible test fixture. It does not declare the package's minimum supported MySQL version. Set `MAATIFY_SEO_TEST_MYSQL_VERSION` to run the same setup with another version. CI uses the same command and the same Compose file. The required persistence matrix covers PHP 8.4 with current dependencies, PHP 8.6 with current dependencies, and PHP 8.4 with lowest supported dependencies.

## Workflow and change-range checks

Run the pinned actionlint release against all repository workflows:

```bash
bash scripts/ci/actionlint.sh
```

The CI whitespace check uses the actual event range. For a pull request it checks the complete change from the merge base to the PR head:

```bash
git diff --check "$PR_BASE_SHA...$PR_HEAD_SHA"
```

For a push to `main`, it checks the event's before and after commits:

```bash
git diff --check "$PUSH_BEFORE_SHA" "$PUSH_AFTER_SHA"
```

Both endpoints must be available commits. CI fetches full history for this check and fails if the event range cannot be verified.

## CI contract

The maintained standalone test matrix covers PHP 8.4, 8.5, and 8.6. The real-MySQL persistence matrix covers PHP 8.4/current dependencies, PHP 8.6/current dependencies, and PHP 8.4/lowest dependencies. The stable terminal required check is **CI Gate**; it succeeds only when the quality, complete standalone test matrix, lowest-dependency, persistence-integration, Consumer Verification, workflow-lint, and release-artifact jobs all succeed.

Security advisories block CI. Abandoned packages block CI. Vulnerable direct dependencies block CI. Vulnerable transitive dependencies block CI. No security-audit ignore list is approved.

Every job with PHP first runs `scripts/ci/verify-php.php`. It prints the PHP version that really runs, and fails when it is not a stable patch of the expected minor version. `tests/PhpConstraintTest.php` checks which PHP versions `composer.json` accepts and refuses, by the rules of Composer.

When a new PHP minor version is stable and `composer.json` accepts it, add it to the matrices in `.github/workflows/ci.yml` before the next release.

The maintained test runner is the standalone suite of `composer test:standalone`. PHPUnit is not an optional or required runner in this repository.

## Release artifact

This check builds the `git archive` and the `composer archive` of the committed `HEAD` in a clean clone:

```bash
php scripts/ci/release-artifact.php
```

It fails when an archive misses a required file, contains a file outside the list of shipped paths and file types, a credentials file, or text that looks like a secret, or differs from the committed files or from the other archive. The output has the commit, the hashes of both archives and of the release documents, and one result for each `RP-…` identifier of the Library Presentation Standard. The hash of the Git archive is the same for each run of a commit. The hash of the Composer archive changes with each run, so compare the Git one.

It also fails when a level 2 heading of `CHANGELOG.md`, or a heading of another level that names a version, is not `[Unreleased]`, `[VERSION]`, or `[VERSION] - YYYY-MM-DD`, or when a section is there twice, has no valid version, or has a date that does not exist.

A prepared version is the first version section of `CHANGELOG.md` when it has no date. For such a version, the command also checks the changelog section and the version in `README.md` and `SECURITY.md`. Before a release, name the version, so that a missing section fails:

```bash
php scripts/ci/release-artifact.php 1.0.0-rc.3
```

The command does not judge the meaning of the text. The Lead reviews the items that it prints at the end, and records the acceptance for the exact version and commit. A `PASS` does not authorize a tag or a release.

## External consumer verification

The consumer harness proves installation and runtime use from two fresh consumer directories. Each run resolves the package through Composer's non-symlink path repository, installs without development dependencies, loads only the consumer's Composer autoloader, and uses the installed package's shipped override schema with real local MySQL. The second consumer also installs the optional `maatify/php-persistence`, so the harness proves that the package works without it and that the admin lists work with it. The harness exercises override creation, metadata generation, HTML escaping, soft deletion, fallback metadata, and table cleanup.

It uses the same MySQL setup as the Integration test:

```bash
bash scripts/integration/with-mysql.sh bash scripts/ci/consumer-verification.sh
```

The harness refuses missing configuration, non-MySQL or non-local DSNs, and databases without the `_test` suffix. It drops and creates only `maa_seo_overrides`, then verifies that this package-owned table is absent after cleanup. It does not use SQLite, mocks, package-root `vendor/`, or a manual source autoloader.

CI runs Consumer Verification on PHP 8.4 and 8.6 against the pinned MySQL fixture. **CI Gate** requires both Consumer Verification matrix jobs, in addition to the existing quality, standalone, lowest-dependency, persistence, workflow-lint, and release-artifact jobs. Consumer Verification provides evidence for the consumer-installation and runtime-integration contract it exercises; passing it does not prove external package publication or Stable eligibility. Release readiness, tagging, and publication remain separately governed by the applicable adopted package and repository standards.
