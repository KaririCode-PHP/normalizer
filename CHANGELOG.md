# Changelog

All notable changes to `kariricode/normalizer` are documented here. The
format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [4.4.0] - 2026-12-31

### Security

- The time that `unique_values` takes grows with the list and not with its square, also when
  a client chose the values, with the two exceptions that SECURITY.md names (#14, CWE-407): in
  a list of more than 100 values, it finds the repeats through a hash with a random key.
  Before, it compared each array and object with all the others, and integers or strings that
  collide in PHP's own hash tables took as long: 65,536 such integers, 687 KB of JSON, kept a
  process busy for 11 seconds (PHP 8.4.29 on a 2.1 GHz Xeon). Update if clients send lists to
  this rule.

### Fixed

- One map can name a field and a field inside it, such as `order` and `order.paidAt`
  (#14, [ADR-010](docs/adr/ADR-010-fields-run-in-the-order-of-the-map.md)): each field
  reads what the ones before it left. Before, the later one replaced the result of the
  earlier one, or put back a key that `blacklist_keys` or `whitelist_keys` had removed.
- `sort_keys` with `recursive` and `object_to_array` no longer change your own data where it
  holds PHP references, such as the one that `foreach ($rows as &$row)` leaves in `$rows`.
  Before, the first sorted your row, and the second made arrays of the objects in your object.
- `unique_values` tells close floats apart, and `float_to_string` writes every digit, whatever
  `serialize_precision` is (#17). Before, with 16 or less, the first could drop one of two,
  and the second wrote `0.1 + 0.2` as `0.3`.
- `unique_values` drops a repeated resource, which is identical to the first.

### Changed

- `denormalize()` converts the fields of a map from the last to the first, and `changes`
  and `changedFields()` list them in that order. The values are the same, unless one field
  lies inside another.
- After a rule that renames the keys of `order`, a later field of the same map uses the new
  name: `order.paid_at` is converted, and `order.paidAt` is skipped. Before, the result had
  both keys.
- In a list of more than 100 rows, those that share one large array in memory can take longer
  in `unique_values` than before if it stands in front of what tells them apart, because up
  to 100,000 values of each row are hashed. Data that comes from JSON shares no arrays.
- `composer security` also runs the test that data cannot set an undeclared property (#14).
- The package declares KaririCode Specification 4.12.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4120-COMPLIANCE](docs/quality/QD-V4120-COMPLIANCE.md).

### Documentation

- SPEC-001 calls ARFA level 1 by its name in the standard, Core.

## [4.3.0] - 2026-12-28

### Security

- Reading a date back with `datetime` leaves text with a NUL byte (`\u0000` in JSON)
  unchanged. PHP's `ValueError` used to reach the caller and end the request.
- A NUL byte in a `timezone` parameter throws `InvalidRuleException` (NRM_3605), as any
  other unknown time zone does.

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
- The tests that check a refusal form the group `fail-closed`, which
  `composer security` now runs.
- The development tools measure cognitive complexity with DevKit's own rule, in place of
  an abandoned extension. Applications are not affected.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- The README now opens with what the library is for, its use cases and its
  feature families (Specification 4.11.0 §17.2, E-101). It no longer says that
  parameter values are checked before the data is read, and *Limits* covers
  misspelled parameter names, rules without an inverse, rules on a field and on
  a field inside it, and lists of records.

## [4.2.1] - 2026-12-20

### Documentation

- Route private vulnerability reports to security@kariricode.org and clarify the
  support boundaries in `SECURITY.md`. No runtime changes.

## [4.2.0] - 2026-12-18

### Added

- `NormalizerServiceProvider` is declared under `extra.kariricode.providers` of composer.json,
  so kariricode/framework 6.1 boots it when the package is installed
  (framework ADR-021); an application that builds it with its own
  configuration passes that instance, which takes the place of the
  declared class.

## [4.1.0] - 2026-12-17

Conformance with KaririCode Specification 4.8.1 (ADR-009). Nothing a 4.0
caller uses is removed; codes stay, and no message repeats a rejected value.

### Added

- One named constructor per rule (§8.4, E-073):
  `InvalidRuleException::rulesNotAList()`, `ruleMalformed()`,
  `ruleNameMissing()`, `ruleParametersNotAMap()`,
  `parameterNotAnInteger()`, `parameterNotAString()`,
  `parameterNotABoolean()`, `parameterNotAnArray()`,
  `parameterBelowMinimum()`, `timezoneInvalid()`, `dateFormatEmpty()`,
  `dateClassInvalid()`, `uuidClassInvalid()`, `prefixEmpty()`,
  `keysNotAList()`, `keysListHoldsAnInvalidKey()`,
  `falseValueSameAsTrue()`, `classNotInstantiable()`, `enumClassInvalid()`
  and `defaultNotAScalar()`.
- Typed failure data, `public private(set)`, on every exception:
  `$field`, `$parameter`, `$minimum`, `$givenType`, `$alias`, `$attribute`,
  `$names`, `$serviceId`, `$resolvedType`, `$property`, `$class`.
- Instruction lane `normalizer-normalize`, with OPcache and with JIT, its
  baseline in `tools/quality/devkit-instructions.json` and `composer
  perf-cachegrind` (§13.4); 4.1.0 counts within 0.02% of 4.0.0 on it.
- `ExceptionShapeTest` in the conformance suite; the exception test checks
  each rule's code, message and data.

### Changed

- Every call site throws the named constructor of its rule;
  `RuleContext::invalid()`, which built the exception its callers threw,
  goes, so each exception reports the line that found the fault (E-074).
- A rule's message no longer repeats the rejected precision or time zone
  (E-047). Messages are not part of the compatibility promise (§32.3).
- Nineteen inline overrides name the analyser limitation beside them; one
  that changed nothing goes (E-077).
- The PER-CS rule set takes its canonical name, `@PER-CS3x0`; a test drops
  its `test` prefix (§19.8).
- CI runs KaririCode Devkit 1.9.0 from its release PHAR, checked by
  SHA-256; `composer.json` declares Specification 4.8.1.

### Deprecated

- `InvalidRuleException::invalidDefinition()` and `invalidParameter()`,
  which take a text: use the named constructor of the rule. Both go in
  5.0.0.
- The public constructors of `ConfigurationException`,
  `InvalidAttributeException`, `InvalidRuleException`,
  `PropertyMismatchException` and `UnsupportedInputException`, inherited
  from their `kariricode/exception` base: each class now declares it with
  `@deprecated 4.1.0 Private in 5.0.0`.

## [4.0.0] - 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 3.x | 4.0 |
  |---|---|
  | `KaririCode\Normalizer\Result\` | `KaririCode\Normalizer\Core\Result\` |
  | `KaririCode\Normalizer\Rule\` | `KaririCode\Normalizer\Core\Rule\` |

- The tests mirror the new folders.
- The lock moves to kariricode/contract 2.16.0 and kariricode/exception
  2.1.10.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [3.2.1] - 2026-12-16

Declares KaririCode Specification 4.6.0. Nothing in the public API is
added, removed or renamed.

### Changed

- `composer.json` declares KaririCode Specification 4.6.0
  (`extra.kariricode.spec`), and `docs/quality/QD-V460-COMPLIANCE.md`
  records the gates it asks for.
- Every public type carries one tier of Specification §32.3 (`@api` or
  `@internal`); the README gains the Compatibility and Limits sections.
- The PHP examples of the README run in CI (`kcode docs:examples:run`).
- CI runs KaririCode Devkit 1.8.0 with the Specification 4.6 gates
  (`spec:check`, `perf:audit`), installs kcode with a verified checksum
  and pins every action by commit SHA.
- The README follows the KaririCode layout, with one license line.

## [3.2.0] - 2026-12-06

The first tagged release. It keeps the 3.x numbering of the March 2026
design, whose engine and attribute specifications were written as 3.2.0
and whose rule reference as 3.1.0; nothing was tagged or published on
Packagist before, so the only earlier code is the `main` branch
(`dev-main`). The 17 rules keep their aliases; the engine, the
attribute support, the errors and every rule's behaviour were rebuilt.

### Spec V4.3.3 conformance (2026-12-02)

**Breaking** (against `dev-main`)

- Requires `kariricode/contract` ^2.12 and `kariricode/exception`
  ^2.0.3; `kariricode/property-inspector` moves from `require` to
  `suggest` and is reached through the kariricode/contract Inspection
  ports (ADR-003).
- `NormalizationRule` is `normalize()`, `denormalize()` and `name()`;
  `supportsNormalization()`, `supportsDenormalization()` and `getName()`
  are gone. A rule returns what it cannot convert unchanged (ADR-002).
- The context is `NormalizationContext` with `$field`, `$data`,
  `$parameters` and typed readers that refuse a parameter of the wrong
  type; `NormalizationContextImpl`, the format, target type and depth
  are gone (ADR-001).
- `denormalize()` runs a field's rules in reverse order, so one map
  serves both directions (ADR-002).
- Rule maps are checked before the data is read: an unknown alias, a
  malformed definition or a missing parameter throws on the first call.
- `AttributeNormalizer::normalize(object)` returns a
  `NormalizationResult`; `denormalize(array, object)` returns a
  `DenormalizedObject` with a copy of the target, declared properties
  only, values checked against their types; the target's declarations
  are read from its class, so its typed properties may be uninitialized
  (ADR-003).
- `ProcessorBridge` became `NormalizationProcessor` and
  `DenormalizationProcessor` (contract `Processor`); `FieldNormalization`
  became `FieldChange`; `NormalizationException` became the marker
  `NormalizerException` with six coded exceptions (ADR-004).
- `datetime` writes `Y-m-d\TH:i:s.uP` unless `format` is set (ATOM
  before); `float_to_string` writes the shortest exact form unless
  `precision` is set (2 decimals before); `enum` reads cases through
  `enum_class`; `object_to_array` builds `class` on the way back.

**Fixed**

- `AttributeNormalizer::denormalize()` wrote every key of the data that
  named a property, undeclared and private properties included
  (`['isAdmin' => true, 'role' => 'admin']` set both, with
  property-inspector 2.1.0); only `#[Normalize]` properties are written
  now, into a copy of a target, with their types checked (ADR-003).
- `object_to_array` threw an `Error` on an object with an uninitialized
  typed property, and its deep conversion cast nested objects to arrays,
  leaking private and protected properties under NUL-prefixed keys; it
  now reads public, initialized properties only and leaves a graph with
  a cycle unchanged.
- `unique_values` compared loosely (`[1, "1", true]` became `[1]`) and
  turned maps into lists; it now compares with `===` and keeps a map's
  keys.
- `snake_case_keys`, `camel_case_keys` and `prefix_keys` overwrote an
  entry when two keys got the same name (`userName` and `user_name`);
  the map is now returned unchanged.
- `float_to_string` rounded to 2 decimals by default (0.1 + 0.2 became
  `"0.30"`), and read `" 1.5"` and `"1e999"` (as INF) back; floats now
  keep every digit and only finite decimal text reads back.
- `datetime` dropped microseconds, read `2026-02-30` as 2 March and
  filled the fields a format lacks with the current time; dates now keep
  their microseconds and are read strictly, missing fields at zero
  (ADR-008).
- `int_to_string` read `"012"` as 12 and `"9223372036854775808"` as
  PHP_INT_MAX; only the decimal form of an int in range reads back now.
- `uuid` kept the braces of `{…}` UUIDs; every accepted form now becomes
  the canonical lowercase string.

**Added**

- Error codes NRM 3600–3699 (`NormalizerCode`) on the
  kariricode/exception families (ADR-004).
- The `class` parameter of `datetime`, `object_to_array` and `uuid`;
  `timezone` for `datetime`; `recursive` for the key-case rules;
  validation of every rule parameter.
- `NormalizerServiceProvider` for kariricode/contract containers; events
  carry the operation.
- The quality gates of Spec V4.3.3 §29.1 through KaririCode Devkit 1.3.1,
  a committed `composer.lock`, CI with pinned actions, the conformance
  suite, this changelog, SECURITY.md and CONTRIBUTING.md (ADR-007).

## [0.1.0] - 2024-10-13

Project setup on `main` (PHP 8.3, development tools in `require-dev`);
never tagged.
