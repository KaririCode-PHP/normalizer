# SPEC-002: Rule Reference

**Version:** 3.1.0 | **ARFA:** 1.3 V4.0

## Collection Rules

| Alias | Class | normalize | denormalize | Parameters |
|-------|-------|-----------|-------------|------------|
| `sort_keys` | `SortKeysRule` | ✅ | — | — |
| `unique_values` | `UniqueValuesRule` | ✅ | — | — |
| `compact` | `CompactRule` | ✅ | — | — |

## Filter Rules

| Alias | Class | normalize | denormalize | Parameters |
|-------|-------|-----------|-------------|------------|
| `whitelist_keys` | `WhitelistKeysRule` | ✅ | — | `keys: list<string>` |
| `blacklist_keys` | `BlacklistKeysRule` | ✅ | — | `keys: list<string>` |
| `default_values` | `DefaultValuesRule` | — | ✅ | `defaults: array<string,mixed>` |

## Format Rules

| Alias | Class | normalize | denormalize | Parameters |
|-------|-------|-----------|-------------|------------|
| `snake_case_keys` | `SnakeCaseKeysRule` | ✅ | ✅ | — |
| `camel_case_keys` | `CamelCaseKeysRule` | ✅ | ✅ | — |
| `prefix_keys` | `PrefixKeysRule` | ✅ | ✅ | `prefix: string` |

## Object Rules

| Alias | Class | normalize | denormalize | Parameters |
|-------|-------|-----------|-------------|------------|
| `datetime` | `DateTimeRule` | ✅ | ✅ | `format: string` (ISO 8601) |
| `enum` | `EnumRule` | ✅ | ✅ | `enum_class: class-string<BackedEnum>` |
| `object_to_array` | `ObjectToArrayRule` | ✅ | — | — |
| `uuid` | `UuidRule` | ✅ | — | — |

## Type Rules

| Alias | Class | normalize | denormalize | Parameters |
|-------|-------|-----------|-------------|------------|
| `bool_to_string` | `BoolToStringRule` | ✅ | ✅ | `true_value`, `false_value` |
| `int_to_string` | `IntToStringRule` | ✅ | ✅ | — |
| `float_to_string` | `FloatToStringRule` | ✅ | ✅ | `precision: int` |
| `null_to_default` | `NullToDefaultRule` | ✅ | — | `default: mixed` |
