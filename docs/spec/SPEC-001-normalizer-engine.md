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

## Quality Gate (kcode DevKit)

This component uses `kcode` (KaririCode DevKit global binary) for all quality checks.
See [ARFA Spec V4.0 §16](https://github.com/KaririCode-Framework/kariricode-devkit) for the full infrastructure standard.

### Bootstrap (once per machine/CI)

```bash
# Install kcode globally
curl -L https://github.com/KaririCode-Framework/kariricode-devkit/releases/latest/download/kcode.phar \
     -o /usr/local/bin/kcode && chmod +x /usr/local/bin/kcode

# Bootstrap project toolchain
kcode init
```

### Common Commands

| Command | Description |
|---------|-------------|
| `kcode quality` | Full pipeline: cs-fix → analyse → test |
| `kcode test` | PHPUnit + pcov coverage |
| `kcode analyse` | PHPStan L9 + Psalm L1 |
| `kcode cs:fix` | Apply KaririCode code style |
| `kcode cs:fix --check` | Dry-run style check |
| `kcode security` | `composer audit` vulnerability scan |

### Internal Tool Direct Access

After `kcode init`, tools are under `.kcode/vendor/bin/`:

```bash
# PHPStan with custom flags
.kcode/vendor/bin/phpstan analyse --level=9 --configuration=.kcode/phpstan.neon src/

# Psalm — auto-add #[Override]
.kcode/vendor/bin/psalm --config=.kcode/psalm.xml --alter --issues=MissingOverrideAttribute

# php-cs-fixer — preview diff
.kcode/vendor/bin/php-cs-fixer fix --config=.kcode/php-cs-fixer.php --dry-run --diff

# PHPUnit — single test filter
.kcode/vendor/bin/phpunit --configuration=.kcode/phpunit.xml.dist --filter=testMyMethod
```
