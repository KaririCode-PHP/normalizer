# KaririCode Normalizer

<div align="center">

[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-22c55e.svg)](LICENSE)
[![PHPStan Level 9](https://img.shields.io/badge/PHPStan-Level%209-4F46E5)](https://phpstan.org/)
[![Rules](https://img.shields.io/badge/Rules-17-22c55e)](https://kariricode.org)
[![Zero Dependencies](https://img.shields.io/badge/Dependencies-0-22c55e)](composer.json)
[![ARFA](https://img.shields.io/badge/ARFA-1.3-orange)](https://kariricode.org)
[![KaririCode Framework](https://img.shields.io/badge/KaririCode-Framework-orange)](https://kariricode.org)

**Bidirectional object↔array normalization for PHP 8.4+ — 17 rules, zero dependencies.**

[Installation](#installation) · [Quick Start](#quick-start) · [Bidirectional](#bidirectional-normalization) · [All Rules](#all-17-rules) · [Architecture](#architecture)

</div>

---

## The Problem

Serialization pipelines break when typed objects aren't converted into portable arrays first:

```php
// DateTimeImmutable, BackedEnum, and nested objects aren't JSON-serializable
json_encode($response);
// → TypeError: DateTimeImmutable could not be encoded
// → enum becomes {"name":"Active","value":"active"} — not what you want
// → no denormalization: you can't reverse the process
```

## The Solution

```php
$engine = (new NormalizerServiceProvider())->createEngine();

$result = $engine->normalize(
    data: [
        'createdAt' => new \DateTimeImmutable('2025-06-15T10:30:00+00:00'),
        'status'    => Status::Active,
        'tags'      => ['php', 'php', 'arfa'],
    ],
    fieldRules: [
        'createdAt' => ['datetime'],
        'status'    => ['enum'],
        'tags'      => ['unique_values', 'sort_keys'],
    ],
);

// $result->get('createdAt') === "2025-06-15T10:30:00+00:00"
// $result->get('status')    === "active"
// $result->get('tags')      === ['arfa', 'php']

// Reverse it — full denormalization
$original = $engine->denormalize(
    $result->getNormalizedData(),
    ['createdAt' => ['datetime'], 'status' => ['enum']],
);
```

---

## Requirements

| Requirement | Version |
|---|---|
| PHP | 8.4 or higher |
| kariricode/property-inspector | ^2.0 |

---

## Installation

```bash
composer require kariricode/normalizer
```

---

## Quick Start

```php
<?php

require_once __DIR__ . '/vendor/autoload.php';

use KaririCode\Normalizer\Provider\NormalizerServiceProvider;

$engine = (new NormalizerServiceProvider())->createEngine();

$result = $engine->normalize(
    data: [
        'createdAt' => new \DateTimeImmutable('2025-06-15T10:30:00+00:00'),
        'tags'      => ['php', 'php', 'arfa'],
        'metadata'  => ['firstName' => 'Walmir', 'lastName' => 'Silva'],
    ],
    fieldRules: [
        'createdAt' => ['datetime'],
        'tags'      => ['unique_values', 'sort_keys'],
        'metadata'  => ['snake_case_keys'],
    ],
);

echo $result->get('createdAt'); // "2025-06-15T10:30:00+00:00"
echo $result->get('tags');      // ['arfa', 'php']
echo $result->get('metadata');  // ['first_name' => 'Walmir', 'last_name' => 'Silva']
```

---

## Attribute-Driven DTO Normalization

```php
use KaririCode\Normalizer\Attribute\Normalize;

class ApiResponse
{
    #[Normalize('datetime')]
    public \DateTimeImmutable $createdAt;

    #[Normalize('enum')]
    public Status $status;

    #[Normalize('snake_case_keys')]
    public array $metadata;
}

$provider   = new NormalizerServiceProvider();
$normalizer = $provider->createAttributeNormalizer();

// Object → Array (for serialization)
$array = $normalizer->normalize($response);

// Array → Object (from deserialization)
$object = $normalizer->denormalize($array, ApiResponse::class);
```

---

## Bidirectional Normalization

```php
// Normalize: object types → primitives
$result = $engine->normalize(
    ['date' => new \DateTimeImmutable(), 'active' => true],
    ['date' => ['datetime'], 'active' => ['bool_to_string']],
);
// date: "2025-06-15T10:30:00+00:00", active: "true"

// Denormalize: primitives → object types (reverse)
$result = $engine->denormalize(
    ['date' => '2025-06-15T10:30:00+00:00', 'active' => 'true'],
    ['date' => ['datetime'], 'active' => ['bool_to_string']],
);
// date: DateTimeImmutable object, active: true
```

---

## Rule Parameters

```php
// DateTime with custom format
#[Normalize('datetime', format: 'd/m/Y')]
public \DateTimeImmutable $date;

// Enum with explicit class (for denormalization)
#[Normalize('enum', enum_class: Status::class)]
public Status $status;

// Float precision
#[Normalize('float_to_string', precision: 4)]
public float $rate;

// Prefix keys
#[Normalize('prefix_keys', prefix: 'usr_')]
public array $userData;
```

---

## All 17 Rules

| Category | Rules | Direction |
|---|---|---|
| **Object** (4) | datetime, enum, object_to_array, uuid | Bidirectional |
| **Type** (4) | bool_to_string, int_to_string, float_to_string, null_to_default | Bidirectional |
| **Collection** (3) | sort_keys, unique_values, compact | Normalize only |
| **Format** (3) | snake_case_keys, camel_case_keys, prefix_keys | Bidirectional (inverse) |
| **Filter** (3) | whitelist_keys, blacklist_keys, default_values | Directional |

---

## Engine API (Programmatic)

```php
$engine = (new NormalizerServiceProvider())->createEngine();

// Normalize with field rules
$result = $engine->normalize(
    ['createdAt' => new \DateTimeImmutable(), 'tags' => ['php', 'php', 'arfa']],
    ['createdAt' => ['datetime'], 'tags' => ['unique_values', 'sort_keys']],
);

$result->getNormalizedData();  // array with processed values
$result->getNormalizations();  // list of FieldNormalization (audit trail)

// Denormalize (reverse)
$result = $engine->denormalize(
    ['createdAt' => '2025-06-15T10:30:00+00:00'],
    ['createdAt' => ['datetime']],
);
```

---

## Ecosystem Position

```
DPO Pipeline:     Input → Validator → Sanitizer → Transformer → Business Logic
Infra Pipeline:   Object ↔ ★ Normalizer ★ ↔ Array ↔ Serializer ↔ String
Cross-Layer:      Request DTO ↔ Mapper ↔ Domain Entity ↔ Mapper ↔ Response DTO
```

The Normalizer bridges **typed objects** and the **universal array format** that feeds the Serializer.

---

## Architecture

### Source layout

```
src/
├── Attribute/       Normalize — field-level normalization annotation
├── Contract/        NormalizationRule · NormalizationContext · NormalizerEngine
├── Core/            NormalizerEngine · NormalizationContextImpl · InMemoryRuleRegistry
├── Exception/       NormalizationException · InvalidRuleException
├── Provider/        NormalizerServiceProvider — factory for engine & attribute normalizer
└── Rule/
    ├── Collection/  SortKeys · UniqueValues · Compact
    ├── Filter/      WhitelistKeys · BlacklistKeys · DefaultValues
    ├── Format/      SnakeCaseKeys · CamelCaseKeys · PrefixKeys
    ├── Object/      DateTime · Enum · ObjectToArray · Uuid
    └── Type/        BoolToString · IntToString · FloatToString · NullToDefault
```

### Key design decisions

| Decision | Rationale | ADR |
|---|---|---|
| Bidirectional rules | Single rule class covers normalize + denormalize | [ADR-001](docs/adr/ADR-001-bidirectional-rules.md) |
| Context-aware format | Rules adapt output per target format (JSON/XML/CSV) | [ADR-002](docs/adr/ADR-002-format-context.md) |
| `final readonly` rules | Immutability, PHPStan L9 | [ADR-003](docs/adr/ADR-003-immutable-rules.md) |

### Specifications

| Spec | Covers |
|---|---|
| [SPEC-001](docs/spec/SPEC-001-normalization-protocol.md) | Normalize/denormalize contract |
| [SPEC-002](docs/spec/SPEC-002-rule-parameters.md) | Parameterized rule annotation |

---

## Project Stats

| Metric | Value |
|---|---|
| PHP source files | 34 |
| Source lines | 1,216 |
| Test files | 13 |
| Test lines | 657 |
| External runtime dependencies | 1 (kariricode/property-inspector) |
| Rule classes | 17 |
| Rule categories | 5 |
| PHPStan level | 9 |
| PHP version | 8.4+ |
| ARFA compliance | 1.3 |

---

## Contributing

```bash
git clone https://github.com/KaririCode-Framework/kariricode-normalizer.git
cd kariricode-normalizer
composer install
kcode init
kcode quality  # Must pass before opening a PR
```

---

## License

[MIT License](LICENSE) © [Walmir Silva](mailto:community@kariricode.org)

---

<div align="center">

Part of the **[KaririCode Framework](https://kariricode.org)** ecosystem.

[kariricode.org](https://kariricode.org) · [GitHub](https://github.com/KaririCode-Framework/kariricode-normalizer) · [Packagist](https://packagist.org/packages/kariricode/normalizer) · [Issues](https://github.com/KaririCode-Framework/kariricode-normalizer/issues)

</div>
