# DEC-002: Contract Breaks Before the First Stable Release

- **Decision ID:** DEC-002
- **Status:** ACTIVE
- **Date:** 2026-12-29
- **Decision Authority:** Project Owner
- **Scope / Concern:** every public contract of `maatify/php-seo` until `v1.0.0`
- **Canonical Contract / Current Owner:** `CHANGELOG.md` and `docs/guides/UPGRADE_FROM_RC2.md`

## Context

The package is in the Release Candidate stage. The review before the first Stable release found contracts that accept wrong data, hide errors, or have the wrong name. After `v1.0.0`, correcting one of them needs a new Major release. DEC-001 allows a break only for the source topology.

## Decision

1. Until `v1.0.0`, a change may break a public contract of an earlier Release Candidate when it corrects a defect, a wrong or missing value, or a deviation from the adopted standards.
2. Each break has an entry with **Breaking** in `CHANGELOG.md`. The upgrade guide says what to do when a normal application can meet it.
3. Old names and behavior get no compatibility layer.
4. A published version, its tag, and its files do not change.
5. This decision ends with the publication of `v1.0.0`. From then on, the package follows Semantic Versioning.

## Rationale

- A correct contract in `v1.0.0` is worth more than compatibility with a Release Candidate, which makes no such promise.
- Compatibility layers would become part of the Stable contract.

## Consequences

- A Host that uses a Release Candidate reads the upgrade guide before each update.
- Reviewers check that every break is recorded.
