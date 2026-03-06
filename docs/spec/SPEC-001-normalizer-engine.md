# SPEC-001: Normalizer Engine

**Version:** 3.2.0 | **ARFA:** 1.3 V4.0

## 1. Engine Contract

```php
final class NormalizerEngine
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, list<NormalizationRule|string|array{NormalizationRule|string, array<string,mixed>}>> $fieldRules
     */
    public function normalize(array $data, array $fieldRules, ?string $format = null): NormalizationResult;
    public function denormalize(array $data, array $fieldRules, ?string $format = null): array;
}
```

## 2. Normalize Flow

```
For each field in $fieldRules:
  1. resolveValue($data, $field)           — dot-notation: "address.city"
  2. For each rule definition in list:
     a. resolveRule($definition)           — alias string → (NormalizationRule, params[])
     b. Build NormalizationContextImpl(field, params, format, targetType)
     c. rule->normalize($value, $context)  → $value (chained)
  3. Set result[$field] = $value
Return NormalizationResult
```

## 3. Rule Definition Formats

```php
// Alias string
'name' => ['trim', 'capitalize']

// Alias with parameters
'bio'  => [['truncate', ['max' => 200]]]

// Direct NormalizationRule instance
'tag'  => [new SlugRule()]
```

## 4. Dot-Notation Field Access

`resolveValue($data, 'address.city')` traverses nested arrays.
Missing keys return `null` — no exception thrown.

## 5. Result

`NormalizationResult` exposes:
- `get(string $field): mixed` — single field value
- `getNormalizedData(): array<string, mixed>` — full result
- `getOriginalData(): array<string, mixed>` — unmodified input
