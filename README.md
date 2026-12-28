# KaririCode Normalizer

[![CI](https://github.com/KaririCode-PHP/normalizer/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/normalizer/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/normalizer)](https://packagist.org/packages/kariricode/normalizer)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.8.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.8.1)

Writes dates, enums, UUIDs and objects in plain form and reads them back, through rule maps or attributes.

Bidirectional normalization for PHP 8.4: dates, enum cases, UUIDs, objects and
scalars written in a plain form and read back into what they were. A rule map
names the rules of each field; `normalize()` runs them in order and
`denormalize()` runs their inverses, last rule first, so one map serves both
directions. A value a rule cannot convert is returned unchanged, never cast or
cut; key rules refuse a renaming that would lose an entry. DTOs normalize
through opt-in `#[Normalize]` attributes and are filled back as type-checked
copies.

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Rules](#rules)
- [Rule maps](#rule-maps)
- [Attributes](#attributes)
- [Results and events](#results-and-events)
- [Integrations](#integrations)
- [Limits](#limits)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Features

- **17 rules, both ways** — objects (`datetime`, `enum`,
  `object_to_array`, `uuid`), types (`bool_to_string`, `int_to_string`,
  `float_to_string`, `null_to_default`), collections (`sort_keys`,
  `unique_values`, `compact`), key formats (`snake_case_keys`,
  `camel_case_keys`, `prefix_keys`) and filters (`whitelist_keys`,
  `blacklist_keys`, `default_values`) — and a registry for your own
  (SPEC-002).
- **Round trips without losses** — dates keep their microseconds and
  offset, floats every digit, integers read back only from their decimal
  form; what does not convert stays as it was (ADR-002, ADR-008).
- **Checked rule maps** — every definition and parameter is checked
  before the data is read, so a mistake throws `InvalidRuleException` on
  the first call (ADR-001).
- **No lost entries** — two keys that would end up with one name leave
  the map as it was (ADR-005).
- **Attributes** — `#[Normalize]` opts a property in with its rules;
  denormalizing writes into a **copy** of a target through the
  kariricode/contract `PropertyChangeApplier`, declared properties only,
  values checked against their types (ADR-003).
- **Integrations** — `NormalizationProcessor` and
  `DenormalizationProcessor` for pipelines (contract `Processor`), a
  `ServiceProvider`, an observer for events (ADR-006).
- **No dependencies** beyond kariricode/contract and
  kariricode/exception.

## Requirements

PHP 8.4 or later, with the mbstring extension.
The candidate supports KaririCode Exception 2.x and 3.x.

## Installation

```bash
composer require kariricode/normalizer
composer require kariricode/property-inspector   # only for #[Normalize] on objects
```

## Usage

```php
<?php

declare(strict_types=1);

use KaririCode\Normalizer\Core\NormalizerEngine;

require 'vendor/autoload.php';

enum Status: string { case Active = 'active'; case Blocked = 'blocked'; }

$engine = new NormalizerEngine();

$map = [
    'createdAt' => [['datetime', ['timezone' => 'UTC']]],
    'status' => [['enum', ['enum_class' => Status::class]]],
    'total' => ['float_to_string'],
    'paid' => ['bool_to_string'],
    'meta' => [['snake_case_keys', ['recursive' => true]], 'sort_keys'],
];

$plain = $engine->normalize([
    'createdAt' => new DateTimeImmutable('2026-12-02 10:30:00.25', new DateTimeZone('America/Fortaleza')),
    'status' => Status::Active,
    'total' => 0.1 + 0.2,
    'paid' => false,
    'meta' => ['sourceChannel' => 'web', 'campaignName' => 'natal'],
], $map)->converted;
// ['createdAt' => '2026-12-02T13:30:00.250000+00:00', 'status' => 'active',
//  'total' => '0.30000000000000004', 'paid' => 'false',
//  'meta' => ['campaign_name' => 'natal', 'source_channel' => 'web']]

$typed = $engine->denormalize($plain, $map)->converted;
// a DateTimeImmutable in UTC, Status::Active, 0.30000000000000004, false,
// ['campaignName' => 'natal', 'sourceChannel' => 'web']
```

## Rules

| Alias | `normalize()` | `denormalize()` | Parameters |
|---|---|---|---|
| `datetime` | a `DateTimeInterface` as text | text in the format, read strictly, to a date | `format` (`Y-m-d\TH:i:s.uP`), `timezone`, `class` |
| `enum` | a case as its value, a pure case as its name | the value or name back to the case | `enum_class` (to read) |
| `object_to_array` | public, initialized properties, nested objects too | a map to `class` through its constructor | `deep` (true), `class` |
| `uuid` | any accepted form to lowercase, hyphenated | the canonical string, or `class::fromString()` | `class` |
| `bool_to_string` | true and false as two words | either word, ignoring case | `true_value`, `false_value` |
| `int_to_string` | an int in decimal | only the decimal form back to an int | — |
| `float_to_string` | the shortest exact form, or rounded | decimal text to a finite float | `precision` |
| `null_to_default` | null as the default | the default as null | `default` (`''`) |
| `sort_keys` | maps sorted by key; lists keep their order | unchanged | `recursive` |
| `unique_values` | values compared with `===`, first kept | unchanged | — |
| `compact` | without null and `''` | unchanged | — |
| `snake_case_keys` | keys to snake_case | keys to camelCase | `recursive` |
| `camel_case_keys` | keys to camelCase | keys to snake_case | `recursive` |
| `prefix_keys` | `prefix` on every key | `prefix` off | `prefix` |
| `whitelist_keys` | only the keys named | the same | `keys` |
| `blacklist_keys` | without the keys named | the same | `keys` |
| `default_values` | the missing keys from `defaults` | the same | `defaults` |

Values a rule does not handle, and values it cannot convert (`"042"` for
`int_to_string`, `"2026-02-30"` for `datetime`, a map that does not fit
the constructor of `class`), are returned unchanged.
[SPEC-002](docs/spec/SPEC-002-rule-reference.md) gives each rule's exact
behaviour.

## Rule maps

A map gives each field a list of rules; fields nest with dots
(`address.city`). A rule is an alias, a `NormalizationRule` instance, or
`[alias or rule, parameters]`:

```php
// illustrative — ZipRule is a rule of your own
$map = [
    'price' => [['float_to_string', ['precision' => 2]]],
    'address.zip' => ['compact', new ZipRule()],
    'tags' => ['compact', 'unique_values', ['sort_keys', ['recursive' => true]]],
];
```

- Fields the input does not have are skipped; neither direction adds
  keys.
- `denormalize()` runs a field's rules backwards: with
  `[['enum', ['enum_class' => Level::class]], 'int_to_string']`,
  `Level::High` becomes `2`, then `"2"`, and `"2"` reads back as `2`,
  then `Level::High`.
- Register your own rules under an alias:
  `$registry = InMemoryRuleRegistry::withDefaults(); $registry->register('money', new MoneyRule());`
  and pass it to the engine.

## Attributes

```php
// illustrative — needs kariricode/property-inspector, the suggested implementation of the Inspection ports
use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\Normalizer\Core\AttributeNormalizer;
use KaririCode\PropertyInspector\Core\ReflectionChangeApplier;
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;

final readonly class Customer
{
    public function __construct(
        #[Normalize('uuid')]
        public string $id = '',
        #[Normalize]                                              // carried as it is
        public string $name = '',
        #[Normalize(['datetime', ['timezone' => 'UTC']])]
        public DateTimeImmutable $since = new DateTimeImmutable('@0'),
        #[Normalize(['enum', ['enum_class' => Status::class]])]
        public Status $status = Status::Active,
        #[Normalize('int_to_string')]
        public int $age = 0,
        public string $passwordHash = '',                        // not declared: never read, never set
    ) {}
}

$normalizer = new AttributeNormalizer(new NormalizerEngine(), new ReflectionPropertyInspector(), new ReflectionChangeApplier());

$plain = $normalizer->normalize($customer)->converted;          // ['id' => '…', 'name' => 'Ana', 'since' => '…', 'status' => 'active', 'age' => '41']
$copy = $normalizer->denormalize(data: $plain, target: new Customer())->object;
```

- Only declared properties are read or written: data cannot set
  `passwordHash` (mass assignment). Keys no declared property has are
  ignored; properties the data lacks keep the target's values.
- `denormalize()` returns a `DenormalizedObject` with the copy (the
  target itself when nothing applied) and the `NormalizationResult`.
- The target's declarations are read from its class, so it may be an
  empty instance whose typed properties are not initialized
  (`public int $count;`); the properties the data does not set stay as
  they were. An object you normalize has its declared properties
  initialized: the inspector reads their values.
- A value must fit its property without coercion: `"41"` does not fit
  an `int` — PHP's reflection would cast it — so
  `PropertyMismatchException` is thrown. Converting is the rules' job;
  the check never converts.
- Rules go positionally: `#[Normalize('compact', ['sort_keys', ['recursive' => true]])]`;
  named arguments throw `InvalidRuleException`.

## Results and events

`normalize()` and `denormalize()` return a `NormalizationResult` with
`original`, `converted` and `changes` (one `FieldChange` per rule that
changed a value, when `NormalizerConfiguration::$trackChanges` is on, the
default), and `get()`, `wasChanged()`, `isFieldChanged()`,
`changedFields()`, `changesFor()` and `changeCount()`. An observer
receives a `NormalizationStartedEvent` (fields, operation, timestamp) and
a `NormalizationCompletedEvent` (result, operation, duration in ms) per
call:

```php
use KaririCode\Normalizer\Core\NormalizerEngine;

$engine = new NormalizerEngine(observer: static fn (object $event) => $dispatcher->dispatch($event));
```

Results and the completed event hold the data: log fields and counts,
not values.

## Integrations

```php
// illustrative — needs kariricode/processor-pipeline, a serializer and your field map
use KaririCode\Normalizer\Integration\DenormalizationProcessor;
use KaririCode\Normalizer\Integration\NormalizationProcessor;
use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;

// kariricode/processor-pipeline 2, or anything that takes a contract Processor
$export = new Pipeline([new NormalizationProcessor($engine, $map), new SerializationProcessor($serializer, 'csv')]);
$import = new Pipeline([new DeserializationProcessor($serializer, 'json'), $sanitize, new DenormalizationProcessor($engine, $map), $validate]);

// a kariricode/contract container
(new NormalizerServiceProvider())->register($container);
```

The provider binds the registry, the engine and the
`AttributeNormalizer` as singletons (bind a `PropertyInspector` and a
`PropertyChangeApplier` for it).

kariricode/framework 6.1 boots `NormalizerServiceProvider` without being told: the
package declares it under `extra.kariricode.providers` of its
composer.json, and `PackageManifest` reads it from the installed
packages. An application that needs another configuration passes its own
instance to `PackageManifest::providers()`, which takes the place of the
declared one.

## Limits

- A value a rule leaves unchanged can reach code that expected the converted type: validate after denormalizing ([ADR-002](docs/adr/ADR-002-plain-forms-both-ways.md)).
- A key map with a collision is not renamed at all ([ADR-005](docs/adr/ADR-005-keys-without-lost-entries.md)).
- Attributes need an implementation of the Inspection ports, such as kariricode/property-inspector, and an enum property takes only a case ([ADR-003](docs/adr/ADR-003-attributes-through-the-inspection-ports.md)).

## Errors

Every exception implements `NormalizerException` and carries a code from
NRM 3600–3699:

| Code | Exception | Family | Meaning |
|---|---|---|---|
| 3601–3606 | InvalidRuleException | Configuration | an alias registered twice or unknown, a malformed definition, a missing or invalid parameter, named arguments on `#[Normalize]` |
| 3620 | ConfigurationException | Configuration | a container binding of the wrong type |
| 3630 | PropertyMismatchException | Validation | a denormalized value that does not fit its property |
| 3631 | InvalidAttributeException | Configuration | an object whose class declares no `#[Normalize]` property |
| 3640 | UnsupportedInputException | Validation | a processor received something other than an array |

Messages name fields, aliases, parameters, properties and types — never
values. Each named constructor states one rule and sets typed data that a
handler reads instead of the message: `$field`, `$parameter`, `$minimum`,
`$givenType`, `$alias`, `$property`, `$class`, `$serviceId`… (ADR-009).

## Conformance

This revision declares KaririCode Specification 4.8.1, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record, measured on the CI run of the revision, is [QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md); the records of earlier versions stay in [docs/quality](docs/quality).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 2 |
| Error codes | NRM 3600–3699 |

## Compatibility

The 31 public types tagged `@api` are covered: within 4.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.8.1 §32.3). The 17 types tagged `@internal` are implementation: other packages do not use them, and they may change in any release. Message texts, performance and cache or serialized formats are not part of the promise.

## Development

The quality gates run through KaririCode Devkit (`kcode` 1.14.0), with
the configs committed at the root; there is no `require-dev`, Docker or
Makefile.

```bash
composer install     # the runtime dependencies, from composer.lock
kcode init           # the toolchain pinned in devkit.php, into .kcode/
composer check       # style, PHPStan, Psalm, complexity, the three suites, mutation
composer security    # validate, audit of both locks, secret scan
composer perf-cachegrind  # the instructions of a normalization, where Valgrind is installed (ADR-009)
composer sbom        # CycloneDX 1.5 to sbom.cdx.json
```

| Gate | Result |
|---|---|
| Tests | unit, integration and conformance suites; 100 % of lines covered |
| Static analysis | PHPStan level max (strict and PHPUnit rules), Psalm error level 1 |
| Mutation testing | MSI recorded in [QD-V480](docs/quality/QD-V480-COMPLIANCE.md) |
| Instruction counts | the normalization lane within 1% of its baseline (§13.4) |
| Complexity | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4, cognitive ≤ 15 |

[CONTRIBUTING.md](CONTRIBUTING.md) lists every gate; design decisions are
in [docs/adr](docs/adr), the specification in [docs/spec](docs/spec).

## Documentation

- [SPEC-001: KaririCode\Normalizer 3.2 — The Engine](docs/spec/SPEC-001-normalization-engine.md)
- [SPEC-002: KaririCode\Normalizer 3.2 — Rule Reference](docs/spec/SPEC-002-rule-reference.md)
- [Architecture decision records](docs/adr) (9)
- [QD-V480-COMPLIANCE: kariricode/normalizer](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/normalizer](docs/quality/QD-V460-COMPLIANCE.md)
- [QD-V433-COMPLIANCE: kariricode/normalizer 3.2.0](docs/quality/QD-V433-COMPLIANCE.md)
- [KaririCode\Normalizer — Documentation](docs/README.md)

## Security

The normalizer converts values; it does not validate them. Validate what
you denormalize, keep `object_to_array`'s `class` and `uuid`'s `class` to
classes your application chose, and prefer `whitelist_keys` to
`blacklist_keys` on input. See [SECURITY.md](SECURITY.md) for the threat
model and the ASVS 5.0 mapping.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/normalizer/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
