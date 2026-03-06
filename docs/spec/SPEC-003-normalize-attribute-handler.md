# SPEC-003: #[Normalize] Attribute Handler

**Version:** 3.2.0 | **ARFA:** 1.3 V4.0

## 1. Attribute Definition

```php
#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
final readonly class Normalize
{
    public function __construct(
        public readonly array|string ...$rules,
    ) {}
}
```

## 2. Rule Format on Attribute

```php
// Single alias string
#[Normalize('trim')]

// Multiple aliases (chained left-to-right)
#[Normalize('trim', 'lowercase')]

// Alias with parameters (array tuple)
#[Normalize(['float_to_string', ['precision' => 2]])]

// Mixed
#[Normalize('trim', ['datetime', ['format' => 'Y-m-d']])]
```

## 3. Handler Lifecycle

```
AttributeNormalizer::normalize($dto)
  │
  ├── PropertyInspector::inspect($dto, NormalizeAttributeHandler)
  │       └── For each property:
  │             Read #[Normalize] metadata → build fieldRules map
  │
  └── NormalizerEngine::normalize($data, $fieldRules)
```

## 4. Bidirectional Support

`AttributeNormalizer::denormalize($array, $protoClass)`:
1. Instantiate a prototype of the target class.
2. Inspect `#[Normalize]` metadata via `PropertyInspector`.
3. Call `NormalizerEngine::denormalize($array, $fieldRules)`.
4. Return reconstructed array — callers map back to domain object.
