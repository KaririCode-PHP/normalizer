# KaririCode Normalizer

[![CI](https://github.com/KaririCode-PHP/normalizer/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/normalizer/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/normalizer)](https://packagist.org/packages/kariricode/normalizer)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.12.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.12.0)

Writes dates, enums, UUIDs and objects in plain form and reads them back, through rule maps or attributes.

Application code works with dates, enums, UUIDs and objects; JSON, CSV files,
queues and database rows hold only text, numbers and arrays. This library
converts between the two with one declaration per field: `normalize()` writes
the plain form, and `denormalize()` reads it back from the same rules.

Use it to export records and import them again, to put typed messages on a
queue, to give the fields of a payload the key style of a partner's API, or to
fill a readonly DTO from request data without exposing its other properties.
It works on plain arrays, and on DTOs through attributes. It needs no
framework and no running service.

## Contents

- [Overview](#overview)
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

## Overview

A rule map names the rules of each field. `normalize()` runs them in order;
`denormalize()` runs their inverses, last rule first, so one map describes both
directions. A value that a rule cannot convert is returned unchanged, never
cast or cut, and every result lists what changed.

| You want to | Use | See |
|---|---|---|
| write dates, enums and floats to JSON or CSV and read the same values back | a rule map with `datetime`, `enum`, `float_to_string` | [Usage](#usage) |
| answer an API request with camelCase keys while the code uses snake_case | `camel_case_keys`, `snake_case_keys` | [Rules](#rules) |
| turn an object into an array, or an array into an object | `object_to_array` | [Rules](#rules) |
| fill a DTO from client data, only in the properties you declared | `#[Normalize]` | [Attributes](#attributes) |
| let only known keys through, or complete missing ones | `whitelist_keys`, `default_values` | [Rules](#rules) |
| convert rows as steps of an export or an import | the two processors | [Integrations](#integrations) |

The normalizer stops at plain arrays and scalars. Writing them as JSON, XML or
CSV is the work of kariricode/serializer, deciding whether values are
acceptable that of kariricode/validator, and copying fields between objects of
different shapes that of kariricode/mapper. Transport, storage and the limits
on input size stay with the application.

## Features

**Conversions**: 17 built-in rules. [Rules](#rules) shows each one in both directions.

| Family | What it does | On the way back |
|---|---|---|
| Dates | writes a date in any format, with microseconds and offset by default | reads it strictly, in a time zone you name, into the date class you choose |
| Enums | writes a case as its value, or its name for a pure enum | finds the case whose value or name is identical |
| Objects | writes the public properties, nested objects included | builds a class you name through its constructor |
| UUIDs | brings every accepted form to the canonical one | gives the canonical string, or an object of your UUID class |
| Scalars | booleans, integers and floats as text; null as a default | reads only text that stands for exactly one value |
| Keys | snake_case, camelCase, a prefix | the opposite case, the prefix removed; two keys never collapse into one |
| Collections | sorts keys, drops duplicates or empty entries | leaves the value as it is: what was dropped does not come back |
| Filters | keeps or removes named keys, adds missing ones from defaults | does the same again |

**Ways to apply them**

- **Rule maps** for arrays: rules chained per field, with parameters, on dotted
  paths into nested data ([Rule maps](#rule-maps)).
- **Attributes** for objects: `#[Normalize]` opts a property in. Data fills a
  copy of the object, only in the declared properties, and each value must fit
  the property's type without coercion. This part needs
  kariricode/property-inspector or your own implementation of two ports
  ([Attributes](#attributes)).
- **Your own rules**: register a rule under an alias, or put an instance in the
  map. The readers that the built-in rules use for dates, keys, words, paths
  and property types are public ([Rule maps](#rule-maps)).

**Observing**

- **Record of changes**: field, rule, value before and value after, in an
  immutable result; it can be turned off
  ([Results and events](#results-and-events)).
- **Events**: an optional observer receives the start and the end of each call,
  with its direction and duration ([Results and events](#results-and-events)).

**Integrations** ([details](#integrations))

- **Pipelines**: one processor per direction for kariricode/processor-pipeline,
  or for any consumer of the kariricode/contract `Processor` port.
- **Containers**: a service provider for kariricode/contract containers, which
  kariricode/framework boots without configuration.

## Requirements

PHP 8.4 or later, with the mbstring extension.
Composer installs kariricode/contract ^2.12 and kariricode/exception ^3.0.

## Installation

```bash
composer require kariricode/normalizer
composer require kariricode/property-inspector   # only for #[Normalize] on objects
```

## Usage

```php
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

use KaririCode\Normalizer\Core\NormalizerEngine;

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

assert($plain === [
    'createdAt' => '2026-12-02T13:30:00.250000+00:00',
    'status' => 'active',
    'total' => '0.30000000000000004',
    'paid' => 'false',
    'meta' => ['campaign_name' => 'natal', 'source_channel' => 'web'],
]);

$typed = $engine->denormalize($plain, $map)->converted;

assert($typed['createdAt'] == new DateTimeImmutable('2026-12-02 13:30:00.25', new DateTimeZone('UTC')));
assert($typed['status'] === Status::Active);
assert($typed['total'] === 0.1 + 0.2);
assert($typed['paid'] === false);
assert($typed['meta'] === ['campaignName' => 'natal', 'sourceChannel' => 'web']);
```

`$plain` holds only strings and arrays, ready for `json_encode()`. The same map
read it back into a date, an enum case, a float and a boolean.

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
- The fields run in the order of the map, and each reads what the ones before
  it left. So one map can open an object and convert a value inside it: `order`
  with `object_to_array`, then `order.paidAt` with `datetime`.
- `denormalize()` runs the map backwards, from the last field to the first, and
  each field's rules backwards too: with
  `[['enum', ['enum_class' => Level::class]], 'int_to_string']`,
  `Level::High` becomes `2`, then `"2"`, and `"2"` reads back as `2`,
  then `Level::High`.
- The aliases and the form of every definition are checked before the data is
  read, so a misspelled alias throws `InvalidRuleException` on the first call.
  The value of a parameter is checked when its rule runs.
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

// kariricode/processor-pipeline, or anything that takes a contract Processor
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

- A value a rule leaves unchanged can reach code that expected the converted
  type: validate after denormalizing
  ([ADR-002](docs/adr/ADR-002-plain-forms-both-ways.md)).
- Not every rule has an inverse: sorted, deduplicated, compacted and filtered
  data is not restored, and a key changes case by words, so `userID` comes back
  as `userId` ([SPEC-002](docs/spec/SPEC-002-rule-reference.md)).
- A misspelled parameter name is not refused: the rule uses its default. An
  invalid parameter value throws only when the input has the field
  ([SPEC-001](docs/spec/SPEC-001-normalization-engine.md)).
- `object_to_array` leaves dates and enum cases inside the object as they are,
  and does not convert an object graph with a cycle
  ([SPEC-002](docs/spec/SPEC-002-rule-reference.md)).
- Where a map names a field and a field inside it, their order decides: a path
  that an earlier rule removed or renamed is skipped without an error
  ([ADR-010](docs/adr/ADR-010-fields-run-in-the-order-of-the-map.md)).
- Paths have no wildcard: to convert a field of every record in a list, call the
  engine per record ([SPEC-001](docs/spec/SPEC-001-normalization-engine.md)).
- A key map with a collision is not renamed at all
  ([ADR-005](docs/adr/ADR-005-keys-without-lost-entries.md)).
- Attributes need an implementation of the Inspection ports, such as
  kariricode/property-inspector, and an enum property takes only a case
  ([ADR-003](docs/adr/ADR-003-attributes-through-the-inspection-ports.md)).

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

This revision declares KaririCode Specification 4.12.0, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record is [QD-V4120-COMPLIANCE](docs/quality/QD-V4120-COMPLIANCE.md).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.12.0 |
| ARFA | 1.3, level 1 |
| [OWASP ASVS](SECURITY.md#asvs-50) | 5.0, level 2 |
| Error codes | NRM 3600–3699 |

The records of earlier versions stay in [docs/quality](docs/quality).

## Compatibility

The 31 public types tagged `@api` are covered: within 4.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.12.0 §32.3). The 18 types tagged `@internal` are implementation: other packages do not use them, and they may change in any release. Message texts, performance and cache or serialized formats are not part of the promise.

## Development

The quality gates run through
[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`), with
the configs committed at the root; there is no `require-dev`, Docker or
Makefile. Install once the release that [ci.yml](.github/workflows/ci.yml) pins
by version and SHA-256, then run:

```bash
composer install     # the runtime dependencies, from composer.lock
kcode init           # the toolchain pinned in devkit.php, into .kcode/
composer check       # style, PHPStan, Psalm, complexity, the three suites, mutation
composer security    # validate, audit of both locks, secret scan, fail-closed tests
composer perf-cachegrind  # the instructions of a normalization, where Valgrind is installed (ADR-009)
composer sbom        # CycloneDX 1.5 to sbom.cdx.json
```

| Gate | Result |
|---|---|
| Tests | unit, integration and conformance suites |
| Static analysis | PHPStan level max (strict and PHPUnit rules), Psalm error level 1 |
| Mutation testing | MSI recorded in [QD-V4120](docs/quality/QD-V4120-COMPLIANCE.md) |
| Instruction counts | the normalization lane within 1% of its baseline (§13.4) |
| Complexity | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4, cognitive ≤ 15 |

[CONTRIBUTING.md](CONTRIBUTING.md) lists every gate; design decisions are
in [docs/adr](docs/adr), the specification in [docs/spec](docs/spec).

## Documentation

- [SPEC-001: KaririCode\Normalizer 4.x — The Engine](docs/spec/SPEC-001-normalization-engine.md)
- [SPEC-002: KaririCode\Normalizer 4.x — Rule Reference](docs/spec/SPEC-002-rule-reference.md)
- [Architecture decision records](docs/adr) (10)
- [QD-V4120-COMPLIANCE: kariricode/normalizer 4.4.0](docs/quality/QD-V4120-COMPLIANCE.md)
- [QD-V4110-COMPLIANCE: kariricode/normalizer 4.3.0](docs/quality/QD-V4110-COMPLIANCE.md)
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
