# QD-V433-COMPLIANCE: kariricode/normalizer 3.2.0

- **Status: PASS** (automated gates)
- **Date:** 2026-12-06 (first recorded 2026-12-02)
- **Component:** kariricode/normalizer 3.2.0; kariricode/contract ^2.12 (2.12.1 locked), kariricode/exception ^2.0.3 (2.0.3 locked); ext-mbstring; kariricode/property-inspector ^3.0 suggested
- **Standards:** KaririCode Spec V4.3.3 §29 (gates) and §32 (supply chain); ARFA 1.3 level 1 (Structural); OWASP ASVS 5.0 level 2
- **Authors:** Walmir Silva <walmir.silva@kariricode.org>

Every automated gate of §29.1 passes, locally (§1) and in CI: run
[47658692376](https://github.com/KaririCode-PHP/normalizer/actions/runs/47658692376)
passed the gates on PHP 8.4.28 and the suites on PHP 8.5.13 with the
lowest dependencies (kariricode/contract 2.12.0, kariricode/exception
2.0.2), at `8acd9ed`, after the correction below; run
[46984813458](https://github.com/KaririCode-PHP/normalizer/actions/runs/46984813458)
had passed them at `8c62041`. The status turns FAIL if a gate fails. PASS covers
the automated gates (G1, G4, G5, G6); G3 needs a second reviewer (§8). No score is assigned (E-006). This is the first quality
record of the package: the `main` branch before it had no lock, no
Psalm, mutation or security gate, and no tagged release.

Corrected on 2026-12-06, before the first tag: `AttributeNormalizer::denormalize()`
passed the target through the inspector, which refuses an annotated
property that is not initialized, so a target without defaults
(`#[Normalize] public int $count;`) was refused with PI_2507 by
kariricode/property-inspector 3.0.0; the suite's inspector read such a
property as null and did not show it. The target's declarations are now
read from its class (ADR-003, SPEC-001 §7), the suite's inspector
refuses as the real one does, and the gates below were measured again.

## 1. Gates (Spec V4.3.3 §29.1)

Measured locally on 2026-12-06 (§2), after the correction. CI reported
the same tests (299, 3,984 assertions) and the same mutants (665: 657
killed, 5 errored, the same 3 escaped).

| Gate | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Tests | `composer test` | all pass, no warning, notice, deprecation or risky test | 299 tests: unit 267, integration 2 (a readonly DTO through JSON and back, a record turned into text only and back through the processors), conformance 30 | pass |
| Conformance | `composer test-conformance` | all pass | 30 tests: `ArfaConformanceTest` 27 (25 rules and 2 documentation checks, §3), `CodeBlockRegistryTest` 3 | pass |
| PHPStan | `composer phpstan` | level max on `src` and `tests`, strict and PHPUnit rules, cognitive complexity ≤ 15 | 0 errors | pass |
| Psalm | `composer psalm` | level 1 on `src`, no baseline | 0 errors; `#[\Override]` required; `NoInterfaceProperties` suppressed in `psalm.xml` (tool limitation, ADR-007); one `@psalm-suppress MixedMethodCall` on the `new` that builds `object_to_array`'s `class` in strict mode (§6) | pass |
| Coding standard | `composer cs-check` | PER-CS (E-045, E-046) | 0 of 81 files to fix | pass |
| Complexity | `composer complexity`, `composer phpstan` | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4 per method of `src`; cognitive ≤ 15 (§13) | 172 methods; no accepted breach (empty baseline) | pass |
| Mutation | `composer mutation` | MSI ≥ 80 and covered-code MSI ≥ 80 (§19.4) | 665 mutants: 657 killed, 5 errored, 3 escaped; MSI 99.55 %, covered-code MSI 99.55 %; mutation code coverage 100 % (§7) | pass |
| Security | `composer security` | valid manifest and lock, no advisory, no secret | manifest and lock valid; no advisories in the runtime lock or in `.kcode/composer.lock`; `kcode secret:scan` 0 findings (self-test ok) | pass |

Line coverage of `src` by the unit and integration suites is 100 % (478
of 478 statements; PCOV, `phpunit --coverage-clover`); §29.1 sets no
coverage budget, mutation testing is the gate (§7).

`composer sbom` (`kcode sbom`) writes a CycloneDX 1.5 document with 2
runtime components (kariricode/contract 2.12.1, kariricode/exception
2.0.2).

The README examples were run outside the repository: the quick start and
the reverse-order map as printed; the attribute example against
kariricode/property-inspector 3.0.0 (`ReflectionPropertyInspector`,
`ReflectionChangeApplier`, a readonly DTO with a UUID, a date, an enum
and an int); the processors inside a kariricode/processor-pipeline 2.0.0
`Pipeline`. The behaviour the CHANGELOG lists as fixed was reproduced on
`main` (`99b13a7`), the attribute case with kariricode/property-inspector
2.1.0, before it was written down.

On 2026-12-06 the attribute example ran again against
kariricode/property-inspector 3.0.0, with a target whose declared
properties are not initialized: it is filled where the data has values
and its undeclared property stays uninitialized.

## 2. Environment and Metadata

| Item | Value |
|---|---|
| Runtime | PHP 8.4.28 CLI, PCOV |
| Toolchain | KaririCode Devkit 1.3.1 with the root configs (ADR-007): PHPUnit 11.5.56, PHPStan 2.3.7 with phpstan-strict-rules 2.1.2 and phpstan-phpunit 2.1.4, Psalm 6.19.1, PHP-CS-Fixer 3.95.27, Infection 0.35.10, tomasvotruba/cognitive-complexity 1.2.0; `kcode complexity`, `kcode secret:scan` and `kcode sbom` from the devkit, no copies in `tools/` |
| Lock | `composer.lock` resolved from Packagist with a clean Composer home; no path repository |
| `extra.kariricode` (gate G4, errata E-044) | `arfa` 1.3 level 1, `asvs` 5.0 level 2, `spec` 4.3.3, `error-code-range` NRM 3600–3699 |
| Error codes | `NormalizerCode`, 10 codes in 3601–3640, prefix NRM; the installed kariricode/exception 2.0.3, the lowest version allowed, lists the block as claimed, with its codes (§8) |

## 3. Conformance Rules (§29.2)

`tests/Conformance/ArfaConformanceTest.php`; all 27 pass.

| Rule | Reference |
|---|---|
| Every source file is strict and declares exactly one named type | §25, PSR-4 |
| Docblocks meet the five comment criteria (C1 summary; Preconditions, Thread-safety, Side effects, Example, References) | §17 |
| Section markers are 72 columns wide (sources and tests) | §25 |
| Concrete classes are final | §5 |
| Values (8 listed: the attribute, the settings, the rule context, the events and the three results) are final readonly | §5.2 |
| Readonly classes declare no property hooks, nor `readonly` again inside | E-040 |
| Class constants are typed | §25 |
| Inheritance inside the package is at most two levels deep | §18 |
| No type keeps mutable static state | §5 |
| Names and methods avoid the forbidden patterns (Interface suffix, Manager/Helper/Util, toArray/fromArray/jsonSerialize, magic accessors) | §18, E-001 |
| Public methods are not bare getters (no parameter) or setters (one parameter) | §18 |
| Regular expressions anchor the end with `\z`, never `$` | §24 |
| Call sites with three or more arguments name them (the printf family and calls of a callable the application supplies are exempt) | §30 |
| Contracts are interfaces (3) | §5, §31 |
| Enums are pure unless an external contract reads the value (`NormalizerCode`), with the justification written down; `Operation` is pure | E-003 |
| Every directory is a namespace segment | PSR-4 |
| Error codes are unique and inside the reserved block | §8 |
| Exceptions are built only by their named constructors; nothing throws an uncoded exception | §8 |
| Every concrete exception belongs to exactly one contract family, implements the package marker and extends a kariricode/exception base | §8.4 |
| `composer.json` declares the ARFA, ASVS and Spec versions and the code range; the runtime is PHP, its mbstring extension, kariricode/contract and kariricode/exception; property-inspector is suggested; no `require-dev` | §29.3 G4, E-044, §31 |
| kariricode/contract and kariricode/exception namespaces are imported only where they belong (Inspection by the attribute classes and the provider, the Runtime family by `AttributeNormalizer`, DI by the provider, Processor by the integrations, the exception bases by `Exception\`) | §31 |
| The 17 rules are final readonly and implement `NormalizationRule` | §5.2, ADR-001 |
| `object` parameters only where the kariricode/contract Inspection ports have them, on the paths of `AttributeNormalizer` that read and copy DTOs, and in `object_to_array`, which exists to read objects | §30, ADR-002, ADR-003 |
| `composer.json` exposes the eight quality gates | §29.1 |
| Supply chain is pinned: lock committed, CI actions by commit SHA | §32 |

Two further tests check the documentation: 8 ADRs with the seven
canonical sections, this record's status line, the SECURITY.md sections
and the CHANGELOG headings; and that the README, SECURITY.md,
CONTRIBUTING.md, the ADRs, the SPECs, this record and the sources cite
Spec V4.3.3.

`CodeBlockRegistryTest` checks that `NormalizerCode` is a valid code
table, that the installed CODE-BLOCKS.md lists 3600–3699 under NRM for
this package, as claimed or released, with no other row overlapping it,
and the documented sub-ranges.

## 4. Error Model (§8)

Every exception implements the marker `NormalizerException`, which
declares `$errorCode` (ADR-004): `InvalidRuleException` (Configuration;
3601–3606), `ConfigurationException` (Configuration; 3620),
`PropertyMismatchException` (Validation; 3630),
`InvalidAttributeException` (Configuration; 3631) and
`UnsupportedInputException` (Validation; 3640). `getCode()` is the
`NormalizerCode` number; messages start with `[NRM_<code>]`, quote
identifiers, and never contain values.

## 5. Security Controls (ASVS 5.0, level 2 declared)

| Control | Test |
|---|---|
| Declared properties only, typed, into copies (V15.3.3) | `AttributeNormalizerTest`, `PropertyTypeTest` |
| Only the application's classes are built (V1.5.2) | `ObjectRulesTest` (`mapsBuildTheClassThroughItsConstructor`, `onlyInstantiableClassesAreBuilt`, `uuidClassesNeedAStaticFromString`, `readingCasesNeedsAnEnum`) |
| Unchanged when not convertible; strict comparisons (V15.3.5) | `TypeRulesTest`, `ObjectRulesTest`, `CollectionRulesTest`, `KeyRulesTest` |
| Public state only, cycles left alone (V15.3.1) | `ObjectRulesTest` (`objectsBecomeTheirPublicInitializedProperties`, `aGraphWithACycleIsLeftAsItIs`) |
| Messages without values (V16.2.5) | `ExceptionsTest` |
| No shared state (V15.4) | the conformance rule on static state |
| No secrets committed | `kcode secret:scan` and its self-test |

SECURITY.md keeps the threat model, the residual risks and the
supply-chain controls.

## 6. Judgment Calls

| Topic | Decision | Reason |
|---|---|---|
| Base | the `main` branch's aliases and rule families, rebuilt; the tarball (3.1.0) only as a reference | `main` had the larger suite and the attribute support; both had the same 17 aliases and the same loss of data (CHANGELOG, Fixed) |
| Version | 3.2.0, the first tag | the highest version the March 2026 design documented; nothing was tagged or published before |
| Unconvertible values | returned unchanged | data problems are the validator's to refuse; a rule that throws would stop a whole map (ADR-002) |
| Denormalizing | the map backwards, each rule's inverse | one map serves both directions (ADR-002) |
| Lossless defaults | microseconds in dates, the shortest exact float form | round trips are exact unless `format` or `precision` says otherwise (ADR-002, ADR-008) |
| Collisions in key rules | the map is left unchanged | no entry is ever dropped (ADR-005) |
| `#[Normalize]` | opt-in; denormalizing into a copy of a target, types checked, nothing converted in the check | mass assignment and coercion (ADR-003) |
| `object_to_array` reading | `new` in a strict file, not `ReflectionClass::newInstanceArgs()` | reflection would cast `"41"` to 41; Psalm cannot see the application's class, hence one `@psalm-suppress MixedMethodCall` with the reason in place |
| `unique_values` | scalars hashed through `var_export()`, arrays and objects compared one by one | linear time on long lists of scalars, `===` semantics kept |
| Code block | 3600–3699 under NRM, the lowest free block after SER | registry rule 3 |
| Toolchain | KaririCode Devkit 1.3.1; complexity, secret scan and SBOM from the devkit | the shared checks live in the devkit since 1.3.0 (ADR-007) |
| Psalm | `NoInterfaceProperties` suppressed | Psalm 6.19 does not model PHP 8.4 interface properties; PHPStan and PHP check them (ADR-007) |
| PER-CS 3.1 | checked with `@PER-CS3.0` | PHP-CS-Fixer 3.95 implements 3.0 (E-046) |

## 7. Mutation Testing

Infection 0.35.10 with `infection.json5`: every default mutator on
`src`, the unit and integration suites, only the test cases that cover
each mutant, a 5 s time-out. Timed-out and errored mutants count as
detected.

| Run | Since the previous run | Mutants | Escaped | MSI | Covered-code MSI |
|---|---|---|---|---|---|
| 1 | first measurement | (not kept) | 35 | 94.7 % | 94.7 % |
| 2 | tests: three-level renaming and sorting, a missing field before a present one, parameters as a list of words and int parameters through the engine, two parameters of one definition, a field changed by two rules, changes of a later field, a capitalized multibyte tail, configured words in capitals, nested keys left alone by default, prefixes on nested arrays, a lone brace beside another character, arrays and plain objects as UUIDs; the cycle path of `object_to_array` a list | 665 | 8 | 98.80 % | 98.80 % |
| 3 | `unique_values` identities through `var_export()`, arrays and objects compared only among themselves | 659 | 3 | 99.54 % | 99.54 % |
| 4 | named arguments for `is_a()`; documentation | 659 | 3 | 99.54 % | 99.54 % |
| 5 | the target's declarations read from its class (`AttributeRules::of()`); tests of a target with uninitialized properties, of the inspector's refusal on an object to normalize, of declarations read without values | 665 | 3 | 99.55 % | 99.55 % |

Run 5 is this record's. The escaped mutants are equivalent:

| File | Escaped | Why equivalent |
|---|---|---|
| `Core/NormalizerEngine.php` | 2 | the divisor that turns nanoseconds into milliseconds, 1,000,000, changed by one: the duration moves by one part per million |
| `Core/PropertyType.php` | 1 | the `(string)` cast of `get_parent_class()`: a property typed `parent` exists only in a class that has one, so the call never returns false |

For the `unique_values` index (#14), the additional `Concat` mutant in
`Core/Rule/Collection/UniqueValuesRule.php` is equivalent. Putting
`object:` after the object id instead of before it still separates
objects from scalar keys and maps exactly the same objects together.

## 8. Open Items

| # | Item | Closes when |
|---|---|---|
| 1 | G3: independent review for P0 findings | a second reviewer signs off |
| 2 | Closed 2026-12-06: kariricode/exception 2.0.3 lists NRM 3600–3699 as claimed, with its codes; `composer.json` requires ^2.0.3, the lock holds 2.0.3, and `CodeBlockRegistryTest` requires the claim (the runs cited above used 2.0.2) | closed |
| 3 | Release v3.2.0 and the Packagist submission; the repository is public since 2026-12-06 | the maintainer tags the release and submits it |
| 4 | Escaped mutants (§7) | each is killed by a test or stays documented as equivalent |
