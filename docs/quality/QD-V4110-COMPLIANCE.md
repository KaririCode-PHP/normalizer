# QD-V4110-COMPLIANCE: kariricode/normalizer

Quality record of version 4.3.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`d518f296b`](https://github.com/KaririCode-PHP/normalizer/commit/d518f296ba5f2fb05277dc1dce28e78d283a5c9c),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 86 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 196 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 48 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | normalizer-normalize: 173,294,072 opcache (-3.37%), 143,847,403 jit (-2.54%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 363 tests, 4,385 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (591 of 591), domain 100.00% (429 of 429); branches: 98.30% (635 of 646), domain 98.26% (565 of 575) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 99%, 814 mutants, 3 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 41 tests, 3,205 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 94 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 33 run, 3 illustrative | pass |

## Reproduction

[CI run 52397783075](https://github.com/KaririCode-PHP/normalizer/actions/runs/52397783075) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`5f500959defe3495b888021b6235742b3b16757b`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review compared the documents with the code, and its corrections are in. This review read every later change, the README, SECURITY.md and the 4.3.0 changelog section, and ran the README attribute example with the real kariricode/property-inspector. It corrected the sentences on kariricode/exception and a pointer to an old mutation result. |
| G3: a manual review for P0 issues | Accepted, no P0 | The earlier manual review found no critical defect, and src/ has not changed since. This review tried dates, time zones, numbers and undeclared properties with hostile values on kariricode/exception 3.0.1 and built the 31 named constructors of the exceptions: every hostile value was refused, ignored or left unchanged, as documented. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 2 agree in composer.json, README, SPEC-001 and SECURITY.md. The earlier review checked the threat table and the ASVS map against code and tests; neither they nor the code changed since. |

The decision covers the commits after that revision as well: they add 3 corrections of documents in the reviewer's own words and this record,
and change nothing else.

Two points stay open. When a map has rules for a field and for a field inside it, the later rule discards the result of the earlier one, as the README limits say. The rule unique_values compares arrays and objects one by one, so bound the size of the input that reaches it. The full test suites, the static analysis and the mutation testing were not repeated by the reviewer.
