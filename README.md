# KaririCode Normalizer

<div align="center">

[![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-22c55e.svg)](LICENSE)
[![PHPStan Level 9](https://img.shields.io/badge/PHPStan-Level%209-4F46E5)](https://phpstan.org/)
[![Psalm](https://img.shields.io/badge/Psalm-Level%201-4F46E5)](https://psalm.dev/)
[![Tests](https://img.shields.io/badge/Tests-143%20passing-22c55e)](tests/)
[![Coverage](https://img.shields.io/badge/Coverage-100%25-22c55e)](tests/)
[![Rules](https://img.shields.io/badge/Rules-17-22c55e)](src/Rule/)
[![ARFA](https://img.shields.io/badge/ARFA-1.3-F97316)](https://kariricode.org)
[![KaririCode Framework](https://img.shields.io/badge/KaririCode-Framework-F97316)](https://kariricode.org)

**Bidirectional object ↔ array normalization for PHP 8.4+.**  
17 built-in rules · zero dependencies · attribute-driven · fully reversible.

[Installation](#installation) · [Quick Start](#quick-start) · [All 17 Rules](#all-17-rules) · [Attribute API](#attribute-api) · [CI Integration](#ci-integration) · [Architecture](#architecture)

</div>

---

## The Problem

PHP serialization pipelines collapse as soon as your domain types leave the domain layer:

```php
// DateTimeImmutable, BackedEnum, and nested objects aren't JSON-serialisable out of the box.
json_encode($apiResponse);
// → TypeError: DateTimeImmutable could not be encoded
// → BackedEnum becomes {"name":"Active","value":"active"} — exposing internals
// → no round-trip: you cannot rebuild the object from the serialised form

// Manual "normalisation" explodes in every controller and service:
$data['createdAt'] = $dto->createdAt->format(DateTimeInterface::ATOM);
$data['status']    = $dto->status->value;
$data['tags']      = array_unique($dto->tags);
// 👆 Repeated in dozens of places — no contract, no reversal, no testability.
```

## The Solution

```php
use KaririCode\Normalizer\Core\NormalizerEngine;
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;

$engine = (new NormalizerServiceProvider())->createEngine();

// Object → portable array (normalize)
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

// Array → object (denormalize — full round-trip)
$restored = $engine->denormalize(
    $result->getNormalizedData(),
    ['createdAt' => ['datetime'], 'status' => [['enum', ['enum_class' => Status::class]]]],
);
// $restored['createdAt'] instanceof DateTimeImmutable ✓
// $restored['status']    === Status::Active           ✓
```

---

## Features

- ✅ **Bidirectional pipeline** — `normalize()` and `denormalize()` are first-class citizens  
- ✅ **17 built-in rules** across 5 categories (Collection, Filter, Format, Object, Type)  
- ✅ **Attribute-driven API** — annotate DTOs with `#[Normalize]`, zero boilerplate  
- ✅ **Zero external dependencies** — only `kariricode/property-inspector` for reflection caching  
- ✅ **PHPStan Level 9 + Psalm Level 1** — full static-analysis compliance  
- ✅ **100% test coverage** — 143 tests, 364 assertions, 100% Classes/Methods/Lines  
- ✅ **ARFA 1.3 compliant** — `final readonly` domain classes, immutable context, `#[Override]`  
- ✅ **ProcessorBridge** — drop-in integration with the KaririCode Transformer pipeline  

---

## Requirements

| Requirement | Version |
|-------------|---------|
| PHP | 8.4+ |
| Composer | 2.x |
| kariricode/property-inspector | ^2.0 |

---

## Installation

```bash
composer require kariricode/normalizer
```

---

## Quick Start

### 1. Engine API (explicit field rules)

```php
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;

$engine = (new NormalizerServiceProvider())->createEngine();

$result = $engine->normalize(
    data:       ['price' => 3.14159, 'keys' => ['B' => 2, 'A' => 1]],
    fieldRules: ['price' => [['float_to_string', ['precision' => 2]]], 'keys' => ['sort_keys']],
);

echo $result->get('price'); // "3.14"
echo json_encode($result->get('keys')); // {"A":1,"B":2}
```

### 2. Attribute API (DTO-driven)

```php
use KaririCode\Normalizer\Attribute\Normalize;
use KaririCode\Normalizer\Provider\NormalizerServiceProvider;

final class UserProfileDTO
{
    public function __construct(
        #[Normalize('trim', 'lowercase')]
        public string $email,

        #[Normalize('datetime')]
        public \DateTimeImmutable $joinedAt,

        #[Normalize('unique_values', 'sort_keys')]
        public array $tags,
    ) {}
}

$provider    = new NormalizerServiceProvider();
$normalizer  = $provider->createAttributeNormalizer($provider->createConfiguration());

$dto    = new UserProfileDTO('  Alice@EXAMPLE.COM  ', new \DateTimeImmutable(), ['php', 'php', 'arfa']);
$result = $normalizer->normalize($dto);

// ['email' => 'alice@example.com', 'joinedAt' => '2025-…', 'tags' => ['arfa', 'php']]
```

---

## Real-World Use Cases

### Use Case 1 — REST API Response Normalisation

Build a portable JSON response from an aggregate root in one pipeline call:

```php
final class OrderResource
{
    #[Normalize('datetime')]
    public \DateTimeImmutable $placedAt;

    #[Normalize('enum')]
    public OrderStatus $status;

    #[Normalize([['float_to_string', ['precision' => 2]]])]
    public float $totalAmount;

    #[Normalize('unique_values', 'sort_keys')]
    public array $tags;
}

// In your controller / response transformer:
$array = $normalizer->normalize($order); // ← single call, zero manual casting
header('Content-Type: application/json');
echo json_encode($array);  // ← 100% JSON-safe
```

---

### Use Case 2 — Import Pipeline (CSV / JSON → Domain Objects)

Denormalize a flat import record back into typed domain values:

```php
$raw = [
    'placedAt'    => '2025-10-01T08:00:00+00:00',
    'status'      => 'pending',
    'totalAmount' => '199.90',
];

$fieldRules = [
    'placedAt'    => ['datetime'],
    'status'      => [['enum', ['enum_class' => OrderStatus::class]]],
    'totalAmount' => [['float_to_string', ['precision' => 2]]],  // string → float on denormalize
];

$domain = $engine->denormalize($raw, $fieldRules);
// $domain['placedAt']    instanceof DateTimeImmutable ✓
// $domain['status']      === OrderStatus::Pending     ✓
// $domain['totalAmount'] === 199.9                    ✓
```

---

### Use Case 3 — Cache-Friendly DTO Serialisation

Convert complex DTOs to a cache-storable array, rebuild on cache hit:

```php
// Store: object → array (normalise)
$serialised = $normalizer->normalize($productDTO);
$cache->set("product:{$id}", $serialised, ttl: 3600);

// Retrieve: array → object (denormalise)
$data       = $cache->get("product:{$id}");
$productDTO = $normalizer->denormalize($data, ProductDTO::class);
```

No custom serialisers, no manual `__sleep`/`__wakeup` — the bidirectional pipeline handles it.

---

### Use Case 4 — Data Sanitisation Before Storage

Apply key formatting, whitelist, and prefix rules before persisting:

```php
$engine->normalize(
    data: $userInputArray,
    fieldRules: [
        'meta' => [
            ['whitelist_keys', ['keys' => ['lang', 'theme', 'timezone']]],
            'snake_case_keys',
            ['prefix_keys', ['prefix' => 'pref_']],
        ],
    ],
);
// Only allowed keys survive, renamed to snake_case, prefixed.
// Result: ['pref_lang' => 'en', 'pref_theme' => 'dark', 'pref_timezone' => 'UTC']
```

---

## All 17 Rules

### Collection

| Rule | Alias | normalize | denormalize | Description |
|------|-------|-----------|-------------|-------------|
| `SortKeysRule` | `sort_keys` | ✅ | — | Sort array keys alphabetically |
| `UniqueValuesRule` | `unique_values` | ✅ | — | Remove duplicate values |
| `CompactRule` | `compact` | ✅ | — | Remove null/empty values |

### Filter

| Rule | Alias | Parameters | Description |
|------|-------|------------|-------------|
| `WhitelistKeysRule` | `whitelist_keys` | `keys: list<string>` | Keep only specified keys |
| `BlacklistKeysRule` | `blacklist_keys` | `keys: list<string>` | Remove specified keys |
| `DefaultValuesRule` | `default_values` | `defaults: array<string, mixed>` | Fill missing keys with defaults *(denormalize)* |

### Format

| Rule | Alias | Parameters | Description |
|------|-------|------------|-------------|
| `SnakeCaseKeysRule` | `snake_case_keys` | — | camelCase → snake_case (normalize) / reverse (denormalize) |
| `CamelCaseKeysRule` | `camel_case_keys` | — | snake_case → camelCase (normalize) / reverse (denormalize) |
| `PrefixKeysRule` | `prefix_keys` | `prefix: string` | Add/remove key prefix bidirectionally |

### Object

| Rule | Alias | Parameters | Description |
|------|-------|------------|-------------|
| `DateTimeRule` | `datetime` | `format: string` (ISO 8601) | `DateTimeInterface` ↔ `string` |
| `EnumRule` | `enum` | `enum_class: class-string` | `BackedEnum` ↔ scalar |
| `ObjectToArrayRule` | `object_to_array` | — | `object`/`stdClass` ↔ `array` (deep) |
| `UuidRule` | `uuid` | — | Normalise UUID to canonical lowercase format |

### Type

| Rule | Alias | Parameters | Description |
|------|-------|------------|-------------|
| `BoolToStringRule` | `bool_to_string` | `true_value`, `false_value` | `bool` ↔ `"true"/"false"` |
| `IntToStringRule` | `int_to_string` | — | `int` ↔ `string` |
| `FloatToStringRule` | `float_to_string` | `precision: int` (default 2) | `float` ↔ formatted string |
| `NullToDefaultRule` | `null_to_default` | `default: mixed` | Replace `null` with a default value |

---

## Attribute API

Annotate DTO properties with `#[Normalize]`. Supports chaining multiple rules and parameterised rules:

```php
use KaririCode\Normalizer\Attribute\Normalize;

final class ReportDTO
{
    // Single rule
    #[Normalize('uuid')]
    public string $id;

    // Chained rules (applied left-to-right)
    #[Normalize('trim', 'lowercase')]
    public string $email;

    // Parameterised rule via array tuple [alias, params]
    #[Normalize(['float_to_string', ['precision' => 4]])]
    public float $rate;

    // Multiple rules with parameters
    #[Normalize(
        ['datetime', ['format' => 'Y-m-d']],
    )]
    public \DateTimeImmutable $reportDate;
}
```

### Bidirectional Attribute Normalisation

```php
$provider   = new NormalizerServiceProvider();
$normalizer = $provider->createAttributeNormalizer($provider->createConfiguration());

// Object → array
$array = $normalizer->normalize($dto);

// Array → object (reconstructed via #[Normalize] metadata)
$dto = $normalizer->denormalize($array, ReportDTO::class);
```

---

## Bidirectional Normalization

Every rule in this library is designed for round-trip fidelity:

```
normalize()     →    portable array / scalar
denormalize()   →    typed domain value
```

| Domain Type | Normalized Form | Denormalized Back |
|-------------|-----------------|-------------------|
| `DateTimeImmutable` | ISO 8601 string | `DateTimeImmutable` |
| `BackedEnum` | scalar (string/int) | `BackedEnum::from()` |
| `stdClass` / object | `array` | — (one-way by default) |
| `bool` | `"true"` / `"false"` | `true` / `false` |
| `float` | `"3.14"` (precision) | `float` |
| `int` | `"42"` | `int` |
| `null` | default value | `null` (reverse) |

---

## CI Integration

This library ships with full **KaririCode Devkit** (`kcode.phar`) CI support:

```yaml
# .github/workflows/ci.yml (excerpt)
- name: Run quality pipeline
  run: |
    kcode init
    # Patch beStrictAboutCoverageMetadata for pcov compatibility
        .kcode/phpunit.xml.dist
    kcode quality
```

**What `kcode quality` runs:**

| Tool | Level | Result |
|------|-------|--------|
| `php-cs-fixer` | KaririCode standard | ✅ |
| `phpstan` | Level 9 | ✅ |
| `psalm` | Level 1 | ✅ |
| `phpunit` + `pcov` | 100% coverage | ✅ |

---

## Architecture

### Design Decisions

| Decision | Rationale | ADR |
|----------|-----------|-----|
| `final readonly` on all domain classes | Enforce immutability; prevent inheritance anti-patterns | S7 — Immutability by Default |
| `NormalizationContext` interface | Decouple rules from engine; enable context-driven parameterised rules | S1 — SRP |
| `PropertyInspector` for attribute scanning | Reflection caching; zero manual `ReflectionClass` loops | S5 — DIP |
| `#[\Override]` on every implementing method | Explicit contract; Psalm/PHPStan enforcement | S8 — Override Contracts |
| `BackedEnum::from()` with prior `is_int|is_string` guard | Type safety for PHPStan L9; avoids fatal on float/null input | S14 — Type Safety |
| `ProcessorBridge` adapter | Plug normalizer into kariricode-transformer pipeline without coupling | S3 — DRY / Adapter |

### Internal Pipeline

```
normalize(data, fieldRules)
    │
    ├─ NormalizationContextImpl::create()     ← immutable context per field
    │       └─ withField() / withParameters()
    │
    ├─ InMemoryRuleRegistry::resolve(alias)   ← O(1) alias lookup
    │
    └─ rule->normalize(value, context)        ← stateless transformation
            └─ NormalizationResult             ← collect + expose result
```

### Project Stats

| Metric | Value |
|--------|-------|
| Source files | 34 |
| Test files | 22 |
| Total source lines | 377 |
| Rule classes | 17 |
| External dependencies | 1 (`kariricode/property-inspector`) |
| PHPUnit tests | 143 |
| Assertions | 364 |
| Line coverage | 100% |
| Method coverage | 100% |
| Class coverage | 100% |
| PHPStan level | 9 (0 errors) |
| Psalm level | 1 (0 errors) |

---

## Ecosystem Integration

| Library | Integration |
|---------|-------------|
| [kariricode/transformer](https://github.com/KaririCode-Framework/kariricode-transformer) | `ProcessorBridge` — plug normalizer into transformer pipeline |
| [kariricode/validator](https://github.com/KaririCode-Framework/kariricode-validator) | Normalize input before validation or after |
| [kariricode/serializer](https://github.com/KaririCode-Framework/kariricode-serializer) | Normalize complex types to JSON-safe arrays |
| [kariricode/property-inspector](https://github.com/KaririCode-Framework/kariricode-property-inspector) | Reflection caching for `#[Normalize]` attribute scanning |
| [kariricode/devkit](https://github.com/KaririCode-PHP/devkit) | `kcode quality` CI pipeline, PHPStan/Psalm/cs-fixer unified runner |

---

## Development

This package keeps no QA tools in `require-dev`. [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs PHPUnit, PHPStan, Psalm, PHP-CS-Fixer and Rector into `.kcode/` (git-ignored) the first time a command needs them.

Install `kcode` once (PHP 8.4+):

```bash
wget https://github.com/KaririCode-PHP/devkit/releases/latest/download/kcode.phar
chmod +x kcode.phar
sudo mv kcode.phar /usr/local/bin/kcode
```

From the repository root:

```bash
composer install          # runtime dependencies only
kcode init                # generate .kcode/ and install the toolchain (first run)
kcode test                # PHPUnit (--coverage, --suite=Unit, any PHPUnit option)
kcode analyse             # PHPStan, then Psalm
kcode cs:fix              # apply the code style (--check reports only)
kcode quality             # the CI gate: cs-fixer, PHPStan, Psalm, PHPUnit
kcode quality --docker    # the same gate inside the kcode PHP container
```

Project overrides go in `devkit.php` (`kcode init --config` writes a template); run `kcode init` after editing it. `kcode clean --all` removes `.kcode/`.

---

## Contributing

Contributions are welcome! Please read our [Contributing Guidelines](CONTRIBUTING.md) and follow the [Code of Conduct](CODE_OF_CONDUCT.md).

1. Fork the repository
2. Create a feature branch: `git checkout -b feat/my-rule`
3. Run the quality pipeline: `kcode quality`
4. Ensure 100% coverage: `kcode test`
5. Submit a pull request against `main`

---

<div align="center">

**Part of the [KaririCode Framework](https://kariricode.org) ecosystem.**

[![GitHub](https://img.shields.io/badge/GitHub-KaririCode-181717?logo=github)](https://github.com/KaririCode-Framework)
[![Packagist](https://img.shields.io/badge/Packagist-kariricode%2Fnormalizer-F28D1A?logo=packagist&logoColor=white)](https://packagist.org/packages/kariricode/normalizer)

*Built with ❤️ by [Walmir Silva](https://github.com/walmir-silva) · [kariricode.org](https://kariricode.org)*

</div>
