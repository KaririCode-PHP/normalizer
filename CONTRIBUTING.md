# Contributing to KaririCode Normalizer

Part of the KaririCode Framework. Contributions follow **ARFA 1.3 (Level 1)**
and the **KaririCode Specification V4.12.0**. A pull request is mergeable only
when `composer check` passes.

## Requirements

- PHP 8.4+ with the mbstring extension, and Composer 2
- [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`):
  install once the release that `.github/workflows/ci.yml` pins by version and
  SHA-256; pcov or Xdebug for mutation testing

There is no `require-dev`, Docker or Makefile: kcode installs the
toolchain pinned in `devkit.php` into `.kcode/` and runs it with the
configs committed at the root (ADR-007).

```bash
git clone https://github.com/KaririCode-PHP/normalizer.git
cd normalizer
composer install     # the runtime dependencies, from composer.lock
kcode init           # the toolchain pinned in devkit.php, into .kcode/
composer check       # cs-check, phpstan, psalm, complexity, the three suites, mutation
composer security    # validate, audit of both locks, secret scan, fail-closed tests
```

## Quality Gates

| Gate | Command | Must report |
|---|---|---|
| Tests | `composer test` (`kcode test --testsuite=unit` for one suite) | OK, no warnings, notices, risky tests or deprecations |
| Conformance | `composer test-conformance` | OK |
| PHPStan, level max, strict and PHPUnit rules, cognitive complexity ≤ 15, `src` and `tests` | `composer phpstan` | `[OK] No errors` |
| Psalm, error level 1 | `composer psalm` | `No errors found!` |
| PER Coding Style | `composer cs-check` (`composer cs-fix` to apply) | 0 files to fix |
| Complexity (§13) | `composer complexity` (`kcode complexity`) | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4; `tools/complexity-baseline.json` may only shrink |
| Mutation testing | `composer mutation` | MSI ≥ 80 and covered MSI ≥ 80 |
| Security | `composer security` (`kcode secret:scan`) | valid manifest and lock, no advisories in either lock, no secrets |
| Fail-closed tests: a fault or hostile input must be refused | `kcode test --group=fail-closed` (also in `composer security`) | OK, at least one test |
| SBOM | `composer sbom` (`kcode sbom`) | CycloneDX 1.5 written to `sbom.cdx.json` |

A surviving mutant is either killed with a test or documented as equivalent
in the quality record of the release.

## Code Standards

1. `declare(strict_types=1)` in every file; one class, interface, enum or
   trait per file.
2. Concrete classes are `final`; rules, contexts, results, events, the
   attribute and settings are `final readonly`.
3. No `toArray()`/`fromArray()`/`jsonSerialize()`, no getters without logic
   (public readonly properties instead), no Manager/Helper/Util names.
4. No global or static mutable state: rules are shared across fields and
   requests, so they keep nothing between calls.
5. A rule has both directions: `normalize()` writes the plain form,
   `denormalize()` reads it back; a value it cannot convert is returned
   unchanged, never cast, cut or partly converted; it reads its
   parameters through the context's typed readers before it looks at the
   value, so a mistake throws `InvalidRuleException` on the first call
   (ADR-001, ADR-002).
6. Patterns anchor with `\A` and `\z`; comparisons are strict.
7. Every exception carries a code from block 3600–3699 and implements
   `Exception\NormalizerException` (ADR-004); `src` throws no SPL
   exception, and messages never quote values.
8. Calls with three or more arguments name them (Spec V4.12.0 §30).
9. A new built-in rule gets a class in `Core/Rule/`, an alias in
   `InMemoryRuleRegistry::withDefaults()`, a row in SPEC-002 and tests of
   both directions, of what it leaves unchanged and of its parameters.

### Documentation

- Every type has a docblock with its role, preconditions, thread safety,
  side effects, an example and references (Spec V4.12.0 §17).
- No tautological docs ("Gets the…", "Normalizes the…", "Represents a…")
  and no `{@inheritDoc}`.

### Testing

- Every behaviour change comes with a test; every bug fix with a regression
  test that fails on the previous code.
- Rule suites go both ways: what a value becomes, what it reads back as,
  what is left unchanged, and each parameter of the wrong type or value
  with the exact message.
- Multibyte and invalid UTF-8 input for every text rule, both ends of
  every range, and shapes built to break a rule (cycles, collisions,
  NAN, -0.0).
- Build exceptions inside a test, not in a data provider, so coverage and
  mutation testing attribute them to it.

## Architecture Decisions

Read `docs/adr/` before structural changes. New decisions get an ADR named
`ADR-NNN-title.md` with the sections Status, Date, Context (with Prior
Art), Decision, Consequences (Positive, Negative), Alternatives Considered
and References.

## Pull Request Process

1. Branch from `main`.
2. Write the failing test first.
3. Implement, then run `composer check`.
4. Add an entry under `[Unreleased]` in `CHANGELOG.md`.
5. Reference the ADRs and SPEC sections your change touches.
