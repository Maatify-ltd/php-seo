# Contributing to Maatify SEO

The Composer package identity is `maatify/php-seo`. This standalone, framework-agnostic library owns its SEO APIs and its own persistence behavior. Host applications own HTTP routes and responses, application entities and data, credentials, and framework-specific wiring. Contributions should preserve those boundaries and the current public contracts documented in [SEO_PACKAGE_REFERENCE.md](SEO_PACKAGE_REFERENCE.md).

## Ways to Contribute

Code, tests, examples, and documentation improvements are welcome. Before changing a public API, package boundary, dependency contract, or architecture, raise the design question with the maintainers so the intended compatibility impact is clear. A GitHub Issue is not required for every contribution.

The [new issue page](https://github.com/Maatify-ltd/php-seo/issues/new/choose) has a form for a bug, a feature request, and a question. A new pull request opens with a short template; remove the parts that do not apply.

Keep changes focused, update relevant documentation and tests, and describe the behavior and verification in the pull request. Do not include unrelated generated files or a `composer.lock` file.

## Local Setup

The repository does not track `composer.lock`; resolve the current compatible development dependencies from the repository root:

```bash
git clone https://github.com/Maatify-ltd/php-seo.git
cd php-seo
composer validate --strict
composer update --no-interaction --prefer-dist --no-progress
composer check-platform-reqs
```

This package and `maatify/php-persistence`, which Composer installs, are proprietary. The [license](LICENSE) is free of charge, but you need a written authorization before use. Ask support@maatify.dev for it.

By submitting a contribution, you grant Maatify Ltd. a perpetual, worldwide, non-exclusive, royalty-free, and irrevocable license to use, copy, modify, distribute, sublicense, and relicense your contribution, and you confirm that you have the right to grant it. Contributing does not give you a license to use the software; you still need the free license described in [LICENSE](LICENSE).

Maatify Ltd. authorizes you to copy, modify, and create derivative works of this software only as needed to prepare and submit a contribution to this repository.

Use PHP 8.4 or newer with `ext-ctype`, `ext-filter`, `ext-json`, `ext-pdo`, and `ext-xmlwriter`, Composer 2, Bash, `curl`, `tar`, `rsync`, and `sha256sum` or `shasum`. The runtime Composer requirements are also listed in [composer.json](composer.json). `maatify/php-persistence` needs `ext-pdo_mysql`. The tests also need `ext-dom`, `ext-pdo_sqlite`, and `ext-simplexml`.

## Local Verification

Run the non-mutating security audit, PHP syntax check, formatting check, PHPStan, standalone test suite, workflow lint, and whitespace check:

```bash
set -euo pipefail

composer audit --no-interaction --abandoned=fail

bash scripts/ci/php-syntax.sh

composer format:check
composer analyse
composer test:standalone

bash scripts/ci/actionlint.sh
git diff --check
```

The maintained runner is the standalone PHP test suite above; this repository does not use PHPUnit. The standalone command intentionally excludes `tests/Integration/*`; `composer test` runs both.

### Real MySQL Integration and Consumer Verification

The persistence Integration test and the Consumer Verification Harness require `pdo_mysql` and Docker with Compose. Each command starts its own MySQL on a free local port, and removes it at the end:

```bash
composer test:integration
bash scripts/integration/with-mysql.sh bash scripts/ci/consumer-verification.sh
```

Both commands fail when Docker or the service is unavailable. The Integration script repeats its test and checks cleanup; the Consumer Verification Harness installs the package through Composer from a separate consumer root and uses the package's production autoload. SQLite, mocks, and fakes are not substitutes for these real persistence gates. See [docs/CI.md](https://github.com/Maatify-ltd/php-seo/blob/main/docs/CI.md) for the database setup, matrix details, and complete local/CI parity requirements.

## Pull Requests and Public Contracts

Explain the problem, the scope of the change, and the checks you ran. Include tests and documentation when observable behavior or a supported contract changes. Keep runtime dependencies direct and justified; do not introduce framework coupling or require host-specific bindings.

Changes to public API, compatibility, persistence semantics, package identity, or architecture need maintainer review before implementation proceeds. Link the relevant design discussion when one exists; an issue is not a prerequisite for every change.

## Security Reports

Do not report vulnerabilities in a public GitHub issue. Send them privately to **support@maatify.dev** or through GitHub. See [SECURITY.md](SECURITY.md) for the link and the reporting policy.

## Lock-File Policy

This reusable Composer library does not commit `composer.lock`. Composer may generate a local lock file during dependency resolution; do not add it to a commit.
