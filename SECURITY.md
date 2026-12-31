# Security Policy — kariricode/normalizer

Part of the KaririCode Framework. Security baseline: OWASP ASVS 5.0, target
level 2 (`extra.kariricode.asvs` in `composer.json`), KaririCode
Specification V4.12.0 §20–§24 and §32.

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Reporting a vulnerability

E-mail [security@kariricode.org](mailto:security@kariricode.org) with a description, the affected
version and a minimal reproduction. Do not open a public issue for
vulnerabilities.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Supported Versions

| Version | Status |
|---|---|
| 4.x | Supported |
| < 4.0 | Not supported |
| `dev-main` before 3.2.0 | Not supported; denormalization set any property the data named, private ones included, object conversion leaked private properties and key rules dropped entries (see CHANGELOG, Fixed) |

## Threat Model

The package turns the application's values into plain forms and plain
forms back into values and DTOs: request data after deserialization,
rows read from files, messages from queues. The rule maps, their
parameters, the attributes, the classes named by `class` and
`enum_class`, and the DTO classes are trusted; the data is not — every
key and value comes from whoever sent it. The threats are data that sets
properties nobody meant to expose, values silently turned into something
else on the way in or out, objects built from classes an attacker
chooses, conversions that run away on hostile shapes, and messages or
results that leak data into logs.

```
client ─► payload ─► deserializer ─► array ─► sanitize ─► DenormalizationProcessor / AttributeNormalizer::denormalize ─► validate ─► copy of a DTO
application values ─► NormalizerEngine::normalize ─► plain array ─► serializer ─► client, file, partner
```

| Threat | Control in this package | Residual risk | ASVS 5.0 |
|---|---|---|---|
| Mass assignment | Only `#[Normalize]` properties are read or written; other keys are ignored; values must fit their property's type without coercion (reflection would cast "41" to 41); `whitelist_keys` limits maps both ways, and a later rule on a field inside does not put a removed key back | A declared property is settable: declare only what clients may send | V15.3.3 |
| Objects built from untrusted data | Only the classes the application names in `class` (`object_to_array`, `uuid`, `datetime`) or `enum_class` are built, through their constructor, `fromString()` or `createFromInterface()`; nothing calls `unserialize()` | Those constructors run on client data: validate in them or before | V1.5.2 |
| Values changed in conversion | A value a rule cannot convert is returned unchanged, never cast or cut; types are checked and values compared strictly (`===` in `unique_values`, no coercion into properties); dates keep microseconds and offset and are read strictly; floats keep every digit; integers read back only from their decimal form in range; key rules refuse to drop an entry | Unchanged values reach the next stage as they came: validate after denormalizing | V15.3.5 |
| Private state exposed | `object_to_array` reads public, initialized properties only, as `get_object_vars()` does from outside the class | Public properties and property hooks are read: keep secrets out of them, or list the fields with `whitelist_keys` | V15.3.1 |
| Runaway conversions | Object graphs with a cycle are left unchanged; `unique_values` finds the repeats of a long list through a hash with a random key, so its time grows with the size of the input, also when a client chose the values; patterns are anchored and linear (no nested quantifiers) | The time of `unique_values` still grows with the square of the list for arrays whose first 100,000 values are the same, or that differ only in a NAN: bound the size of inputs | V15.2.2, V1.3.12 |
| Values leaking through logs | Exception messages name fields, aliases, parameters, properties and types, never values, quoted through kariricode/exception (control characters neutralized, long names cut); `NormalizationStartedEvent` carries field names only | `NormalizationResult`, `FieldChange` and `NormalizationCompletedEvent` hold values by design: log names and counts | V16.2.5 |
| Shared state between requests | The engine, rules, contexts, results and events are immutable; DTOs are filled into copies; no static state | A registry is mutable until shared: register at boot | V15.4 |

## ASVS 5.0

Level 2 is the target. The controls above map to these tests:

| Control | Test |
|---|---|
| Declared properties only, typed | `AttributeNormalizerTest` (`aCopyOfTheTargetTakesTheDeclaredValues`, `aValueThatDoesNotFitItsPropertyIsRefused`, `aChangeTheApplierRejectsIsRefusedWithItsCause`), `PropertyTypeTest`, `KeyRulesTest::keysTheWhitelistDoesNotNameNeverPass` |
| Only the application's classes are built | `ObjectRulesTest` (`mapsBuildTheClassThroughItsConstructor`, `onlyInstantiableClassesAreBuilt`, `uuidClassesNeedAStaticFromString`, `readingCasesNeedsAnEnum`) |
| Unchanged when not convertible | `TypeRulesTest`, `ObjectRulesTest` (`otherValuesAreNotUuids`, `mapsThatDoNotFitTheConstructorAreLeftAsTheyAre`, `aDateWithANulByteIsLeftAsItIs`), `KeyRulesTest` (collisions) |
| No private state, no cycles | `ObjectRulesTest` (`objectsBecomeTheirPublicInitializedProperties`, `privateAndProtectedStateIsNeverRead`, `aGraphWithACycleIsLeftAsItIs`) |
| Messages without values | `ExceptionsTest` |
| No static state | the conformance rule on static properties and variables |
| Removed keys stay removed | `NormalizerEngineTest::aKeyThatAnEarlierFieldRemovedIsNotPutBack` |
| Repeats of a long list found in linear time | `CollectionRulesTest` (`theArraysOfALongListAreNotComparedOneByOne`, `valuesThatCollideInPhpTakeNoLongerThanOthers`, `arraysThatBeginAlikeTakeNotMuchLongerThanOthers`), `IdentityTest::aHashDependsOnTheSecret` |
| Repeats are those that `===` finds | `CollectionRulesTest::theValuesKeptAreThoseThatAStrictComparisonKeeps`, `IdentityTest` (`differentScalarsAndObjectsHaveDifferentHashes`, `differentArraysHaveDifferentHashes`) |
| The data of the caller stays as it is | `CollectionRulesTest::sortingKeysLeavesTheRowsOfTheCallerAsTheyAre`, `ObjectRulesTest::theObjectKeepsItsOwnObjectsBehindAReference` |
| No secrets committed | `kcode secret:scan` and its self-test |

The tests that inject a fault or hostile input and expect a refusal form the
group `fail-closed`: run them with `kcode test --group=fail-closed`.

## Supply Chain

- Runtime dependencies are `kariricode/contract` and
  `kariricode/exception`, plus the mbstring extension;
  `kariricode/property-inspector` is suggested. No network, file or
  process access.
- `composer.lock` is committed, resolved from Packagist with a clean
  Composer home, with no path repository.
- `composer security` validates the manifest and the lock, audits the
  runtime lock and the toolchain lock (`.kcode/composer.lock`) for
  advisories, scans the tree for secrets (`kcode secret:scan`) and runs the
  fail-closed tests.
- `composer sbom` writes a CycloneDX 1.5 document (`kcode sbom`); CI
  keeps it as a build artifact.
- The toolchain is pinned in `devkit.php`; CI installs the
  `kcode` release named in `.github/workflows/ci.yml` with
  a verified SHA-256, pins every action by its full commit SHA and runs
  the dependency review on pull requests.
- Release tags are created by the maintainer (Spec V4.12.0 §32).

## Hardening checklist for applications

- Deserialize, sanitize, denormalize, then validate; declare only what
  clients may set on a DTO.
- Use `whitelist_keys` on maps that come from clients.
- Name in `class` and `enum_class` only classes whose constructors and
  factories are safe on client data.
- Register custom rules at boot, then share the engine.
- Keep results and the completed event out of logs, or redact them.
- Treat `InvalidRuleException`, `InvalidAttributeException` and
  `ConfigurationException` as bugs in the setup, and
  `PropertyMismatchException` and `UnsupportedInputException` as data
  that breaks a rule.
