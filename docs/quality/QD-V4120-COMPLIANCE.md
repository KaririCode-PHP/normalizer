# QD-V4120-COMPLIANCE: kariricode/normalizer

Quality record of version 4.4.0 against KaririCode Specification 4.12.0 (§29.4).
The gates ran on 2026-12-31 on revision [`b4cfa3aeb`](https://github.com/KaririCode-PHP/normalizer/commit/b4cfa3aeb9032dee54692a6e49887da2ac3db0d3),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commit after it adds these results and changes nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.12.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, is decided from the receipt of the exact commit of the release (§24.7), so its
result cannot be in this file: the GitHub release publishes the receipt and the SHA-256 of its `SHA256SUMS`.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 90 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 202 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 49 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | normalizer-normalize: 177,769,082 opcache (-0.87%), 148,270,414 jit (+0.46%) instructions per steady pass, with PHP 8.4.28 | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 396 tests, 6,071 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (619 of 619), domain 100.00% (457 of 457); branches: 98.25% (674 of 686), domain 98.21% (604 of 615) (a lower bound: 3 tests left out of the branch count, two that compare times and one with 20,000 levels) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 98%, 864 mutants, 12 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 41 tests, 3,274 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 104 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 7 checks passed, 1 warning: DevKit 1.15.0 checks against 4.11.0, and neither 4.11.1 nor 4.12.0 changed a check | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 33 run, 3 illustrative | pass |

The PHP 8.4.28 of the instruction counts is not the build of the baseline. On it, 4.3.0 counts 176,937,082 opcache
and 146,656,414 jit, 2.1% and 2.0% more than [its record](QD-V4110-COMPLIANCE.md) says. Against these two numbers,
4.4.0 counts 0.5% more with OPcache and 1.1% more with the JIT.

The 12 mutants that the tests do not detect change no result:

| Where | Mutants | Why |
|---|---|---|
| `Identity` | 4, the parts of a text in another order | identical values still share a hash, and different ones do not |
| `UniqueValuesRule` | 2, a secret of 15 or 17 bytes | nobody can predict one of them either |
| `UniqueValuesRule` | 2, a limit that is one higher or lower | the values take the other way to the same result |
| `UniqueValuesRule` | 1, `false` in place of `true` for a hash that was seen | `isset()` answers the same for both |
| `NormalizerEngine` | 2, a millisecond of 999,999 or 1,000,001 nanoseconds | the duration of an event differs by a millionth |
| `PropertyType` | 1, the class of `parent` without a cast | PHP refuses the type `parent` in a class that has none |

## Reproduction

[CI run 53010339370](https://github.com/KaririCode-PHP/normalizer/actions/runs/53010339370) ran every check above except coverage and the instruction counts,
which CI does not repeat. Its second job ran the same 396 tests with PHP 8.5.14 and the lowest dependencies, and all pass.

Coverage ran on the same files with PHP 8.4.29: `kcode test --coverage` with PCOV 1.0.12 for lines, and PHPUnit
with `--path-coverage` and Xdebug 3.5.3, OPcache off, for branches. The instruction counts of both versions ran with
Valgrind 3.22.0 and PHP 8.4.28, built from the tag `php-8.4.28` of php-src with GCC 13.3.0.

CI has no Windows. The contributor dubstefu ran the suite there with PHP 8.4.29 on `5e9073d`, one commit earlier, with
`serialize_precision` at -1, 5, 14 and 17, and all 393 tests [passed](https://github.com/KaririCode-PHP/normalizer/pull/17#issuecomment-8260792950).

## Not automated

An independent reviewer decided these gates on 2026-12-31, on revision
`b4cfa3aeb9032dee54692a6e49887da2ac3db0d3`, for every change since 4.3.0. The reviewer is an AI agent (Claude).
It refused G2 and G4 on `9d5cc0a` and G2 on `5e9073d`, two earlier revisions of this version, and some sentences of
the documents are in its words.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | The reviewer read the README, the 4.4.0 changelog section, ADR-010, SPEC-001, SPEC-002, SECURITY.md, CONTRIBUTING.md and the docblocks of the changed types, and ran or measured what they state. The sentences that it had refused, most of them on the cost of `unique_values`, are corrected. The README counts its 31 `@api` and 18 `@internal` types correctly, and 33 examples run. |
| G3: a manual review for P0 issues | Accepted, no P0 | The reviewer read the whole diff of `src/` and ran it beside 4.3.0. 110,172 random maps without overlapping fields gave the same values and changes, and 63,932 with overlapping fields gave what 4.3.0 gives when it is called once per field. `unique_values` kept what a loop over `===` keeps in 12,000 random lists with 2.8 million values, and for 14 shapes of JSON built to be expensive its time per megabyte did not grow. No rule changed the data of the caller in 120,000 calls on data full of PHP references. The `@api` types have the surface of 4.3.0. |
| G4: the declared levels have evidence | Accepted | ARFA 1.3 level 1 and ASVS 5.0 level 2 agree in composer.json, README, SPEC-001 and SECURITY.md. All 24 test methods that SECURITY.md names exist and pass. The tests noticed 19 of 20 defects that the reviewer put into the engine and the changed rules by hand. The one left, a constant key for the hash, changes no result, so that the key is random rests on reading `UniqueValuesRule`. |

The reviewer proposed three pieces of `src/` during the review: the loop in `SortKeysRule::sorted()`, the line in
`ObjectToArrayRule::walk()` that copies the array, and the arm for closed resources in `Identity::text()`. The idea of
a hash with a random key, the test `theArraysOfALongListAreNotComparedOneByOne`, the texts that collide in
`valuesThatCollideInPhpTakeNoLongerThanOthers` and the closed resource in
`aRepeatedResourceIsDroppedInAListOfAnyLength` came from the reviewer too. On these the reviewer is not independent;
the author of the release read and tested them as their reviewer. Each piece of `src/` has a test that fails without
it.

The decision covers the commit after that revision as well: it adds this record and changes nothing else.

Two points stay open. `unique_values` still takes quadratic time for arrays whose first 100,000 values are the same,
or that differ only in a NAN, as SECURITY.md says. Rows that share one large array in memory, in front of what tells
them apart, take longer than in 4.3.0, as the changelog says. The reviewer read the mutation result and the audit of
the locks in the CI run, and did not measure the instruction counts, run anything on Windows or open the external
links of the README.
