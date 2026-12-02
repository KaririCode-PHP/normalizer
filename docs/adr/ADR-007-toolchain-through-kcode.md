# ADR-007: Quality Gates through KaririCode Devkit 1.3.1, with the Root Configs

## Status

Accepted — V3.2.0

## Date

2026-12-02

## Context

The `main` branch had no `require-dev`, Docker or Makefile already: CI
downloaded the latest kcode release, unpinned and unverified, let it
generate its own configurations, patched the generated PHPUnit file
(`beStrictAboutCoverageMetadata="false"`) and ran `kcode quality`, with
actions pinned by tag only. There was no lock, no Psalm gate, no
mutation testing, no security check and no SBOM; `devkit.php` only
excluded the tests from the style check.

KaririCode Specification V4.3.3 §29.1 names eight gates: the tests, the
conformance suite, PHPStan at level max, Psalm at error level 1, PER
Coding Style, the §13 complexity budgets, mutation testing with MSI ≥
80, and security. The ecosystem runs them through KaririCode Devkit with
the configs a component commits (`'root_configs' => true`). Devkit
1.3.0 took over the complexity check, the secret scan and the SBOM that
each component used to carry in `tools/`; kariricode/parser removed its
copies when it moved to 1.3.0 and 1.3.1.

### Prior Art

- KaririCode Devkit 1.3.1 (`kcode init`, `kcode test`, `kcode run`,
  `kcode complexity`, `kcode secret:scan`, `kcode sbom`).
- kariricode/parser ADR-010 and its DevKit 1.3.0 migration: the shared
  scripts removed, the consumer's complexity baseline kept.
- kariricode/serializer ADR-007: the same gates with Devkit 1.2.2 and
  the scripts in `tools/`.

## Decision

| Item | Before (`main`) | Now |
|---|---|---|
| Runtime | PHP ^8.4, kariricode/property-inspector ^2.0 | PHP ^8.4 with ext-mbstring declared, `kariricode/contract` ^2.12 (ADR-003, ADR-006), `kariricode/exception` ^2.0.2 (ADR-004); `kariricode/property-inspector` suggested |
| Tools | kcode "latest", generated configs | `devkit.php` with the root configs: PHPUnit 11.5.56, PHPStan 2.3.7 with phpstan-strict-rules 2.1.2, phpstan-phpunit 2.1.4 and tomasvotruba/cognitive-complexity 1.2.0, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.10 |
| Shared checks | none | `kcode complexity src tools/complexity-baseline.json` (empty baseline), `kcode secret:scan` and its self-test, `kcode sbom`; no copies in `tools/` |
| `composer.lock` | none | committed, resolved from Packagist with a clean Composer home; `export-ignore` |
| Suites | unit, integration, conformance (generated configuration, coverage metadata relaxed) | unit, integration and conformance (Spec V4.3.3); warnings, notices, deprecations and risky tests fail |
| Static analysis | PHPStan through `kcode quality` | PHPStan level max on `src` and `tests` with the strict, PHPUnit and cognitive rules; Psalm level 1 on `src`, no baseline, `#[\Override]` required |
| Mutation, security | none | `composer mutation` (MSI ≥ 80, covered MSI ≥ 80); `composer security`: validation, audit of both locks, secret scan |
| CI | actions by tag, kcode unpinned | the gates on PHP 8.4 with pcov, kcode 1.3.1 pinned by version and SHA-256, actions by commit SHA; the suites on PHP 8.5 with the lowest versions the constraints allow; dependency review on pull requests |
| `extra` | ARFA only | `kariricode`: `arfa` 1.3 level 1, `asvs` 5.0 level 2, `spec` 4.3.3, `error-code-range` NRM 3600–3699; `branch-alias` `3.x-dev` |

Psalm 6.19 does not model PHP 8.4 interface properties
(`NormalizationContext::$field`, `$data`, `$parameters`,
`NormalizerException::$errorCode`); `psalm.xml` suppresses
`NoInterfaceProperties`, as the other components do.

## Consequences

### Positive

- The package runs the same gates, commands and versions as the other
  components; both locks are audited; the shared checks are maintained
  once, in the devkit.

### Negative

- Contributors need kcode 1.3.1; plain `composer install` gives the
  runtime only.
- A toolchain upgrade is a change to `devkit.php`, verified by running
  every gate.

## Alternatives Considered

- **Tools in `require-dev`:** the toolchain's dependencies would mix
  with the package's in one lock (Spec V4.3.3 §32 keeps them apart).
- **Scripts copied into `tools/`:** what the components did before
  Devkit 1.3.0; every fix had to be copied everywhere.
- **Psalm baseline:** hides errors instead of fixing them; the code
  passes without one.

## References

- KaririCode Specification V4.3.3 §13, §19.4, §25, §29.1, §32, E-044,
  E-046.
- KaririCode Devkit 1.3.1.
