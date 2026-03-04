# KaririCode\Normalizer

**Bidirectional object↔array normalization for PHP 8.4+ — 17 rules, zero dependencies.**

[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.4-blue)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3-orange)]()
[![Rules](https://img.shields.io/badge/rules-17-brightgreen)]()

Part of the [KaririCode Framework](https://github.com/kariricode) processing ecosystem.

## Why KaririCode\Normalizer

- **Bidirectional**: every rule implements both `normalize()` and `denormalize()`
- **17 built-in rules** across 5 categories — Object, Type, Collection, Format, Filter
- **Attribute-driven**: `#[Normalize]` on DTO properties for declarative normalization
- **Format-aware**: context carries target format for conditional logic
- **Zero external dependencies** — pure PHP 8.4+
- **Same architecture** as Validator, Sanitizer, Transformer, Mapper, Serializer

## Installation

```bash
composer require kariricode/normalizer
```

## Quick Start

```php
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

$provider = new NormalizerServiceProvider();
$normalizer = $provider->createAttributeNormalizer();

// Object → Array (for serialization)
$array = $normalizer->normalize($response);

// Array → Object (from deserialization)
$object = $normalizer->denormalize($array, ApiResponse::class);
```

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

## All 17 Rules

| Category | Rules | Direction |
|----------|-------|-----------|
| **Object** (4) | datetime, enum, object_to_array, uuid | Bidirectional |
| **Type** (4) | bool_to_string, int_to_string, float_to_string, null_to_default | Bidirectional |
| **Collection** (3) | sort_keys, unique_values, compact | Normalize only |
| **Format** (3) | snake_case_keys, camel_case_keys, prefix_keys | Bidirectional (inverse) |
| **Filter** (3) | whitelist_keys, blacklist_keys, default_values | Directional |

## Engine API (Programmatic)

```php
$engine = (new NormalizerServiceProvider())->createEngine();

// Normalize with field rules
$result = $engine->normalize(
    ['createdAt' => new \DateTimeImmutable(), 'tags' => ['php', 'php', 'arfa']],
    ['createdAt' => ['datetime'], 'tags' => ['unique_values', 'sort_keys']],
);

$result->getNormalizedData();     // array with processed values
$result->getNormalizations();     // list of FieldNormalization (audit trail)

// Denormalize (reverse)
$result = $engine->denormalize(
    ['createdAt' => '2025-06-15T10:30:00+00:00'],
    ['createdAt' => ['datetime']],
);
```

## Ecosystem Position

```
DPO Pipeline:     Input → Validator → Sanitizer → Transformer → Business Logic
Infra Pipeline:   Object ↔ ★ Normalizer ★ ↔ Array ↔ Serializer ↔ String
Cross-Layer:      Request DTO ↔ Mapper ↔ Domain Entity ↔ Mapper ↔ Response DTO
```

The Normalizer bridges **typed objects** and the **universal array format** that feeds the Serializer.

## Architecture

- ARFA 1.3 compliant (immutable context, reactive pipeline, observability events)
- Quality Directive V4.0 (all rules `final readonly`, zero dependencies)
- See [docs/](docs/) for 3 ADRs, 2 SPECs, and compliance report

## Metrics

| Metric | Value |
|--------|-------|
| Source files | 34 |
| Source lines | 1,216 |
| Test files | 13 |
| Test lines | 657 |
| Total | **47 files / 1,873 lines** |
| Rule classes | 17 |
| Rule categories | 5 |
| External dependencies | **0** |

## License

MIT © Walmir Silva — KaririCode Framework
