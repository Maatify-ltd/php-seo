# Maatify SEO Documentation

This index points to the current package contract, maintained usage guidance,
architecture documents, and active future planning for the Maatify SEO library.

## Documentation authority

The repository documentation follows this authority model:

```text
Executable truth
- composer.json
- src/**
- schema/**
- tests/**

Canonical package contract
- SEO_PACKAGE_REFERENCE.md

Maintained documentation
- README.md
- docs/guides/**
- docs/SEO/library/**
- docs/CI.md (repository only)

Future planning
- docs/roadmap/ROADMAP.md (repository only)
- active proposals only

Governance (repository only, not included in package archives)
- https://github.com/Maatify-ltd/php-seo/tree/main/docs/php-engineering-standards
- https://github.com/Maatify-ltd/php-seo/blob/main/docs/decisions/DECISIONS_INDEX.md
```

## Reading paths

- Start with the [package README](../README.md) for an overview and quick start.
- Use the root [SEO_PACKAGE_REFERENCE.md](../SEO_PACKAGE_REFERENCE.md) for the
  canonical package contract and public runtime inventory.
- Follow the [usage guide](guides/USAGE_GUIDE.md) and
  [integration guide](guides/INTEGRATION_GUIDE.md) for maintained usage and host
  integration guidance.
- Upgrading from `v1.0.0-rc.2`: see the
  [upgrade guide](guides/UPGRADE_FROM_RC2.md) and the
  [namespace migration guide](guides/NAMESPACE_MIGRATION.md).
- Use the [SEO library handbook](SEO/library/README.md) and its architecture
  contracts for detailed current behavior.
- See [CI operations](https://github.com/Maatify-ltd/php-seo/blob/main/docs/CI.md) for local verification commands and configured
  checks.
- Review the [roadmap](https://github.com/Maatify-ltd/php-seo/blob/main/docs/roadmap/ROADMAP.md) for the accepted future work and its
  link to the active admin control-layer proposal.

When a claim concerns current package behavior, check the executable truth and
the canonical package contract. Supporting documentation explains those
contracts and gives integration guidance.

The Host owns entity URLs and the slug lifecycle, including generation,
normalization, uniqueness, history, and old-slug lookup. SEO accepts an optional
Host-provided slug only through its URL-generation port and does not require a
Slug library. If a Host uses one, integration belongs to the Host or an adapter.
