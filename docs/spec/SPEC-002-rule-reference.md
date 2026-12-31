# SPEC-002: KaririCode\Normalizer 4.x — Rule Reference

- **Version:** 4.x
- **Rules:** 17, all registered by `InMemoryRuleRegistry::withDefaults()`

Every rule reads its parameters before the value, through the typed
readers of SPEC-001 §4: a missing required parameter throws
`InvalidRuleException` 3604, a parameter of the wrong type or value 3605,
in the direction that uses it, whatever the value. "Unchanged" means
the value given is returned as it is (`===`).

## 1. Objects (`Core\Rule\Object`)

| Alias | Name | Parameters |
|---|---|---|
| `datetime` | `object.datetime` | `format` (non-empty string, `Y-m-d\TH:i:s.uP`), `timezone` (an identifier), `class` (DateTimeImmutable, DateTime or a subclass of either; DateTimeImmutable) |
| `enum` | `object.enum` | `enum_class` (an enum; required to read) |
| `object_to_array` | `object.to_array` | `deep` (bool, true), `class` (an instantiable class) |
| `uuid` | `object.uuid` | `class` (a class with a public static `fromString()`) |

**`datetime`** (ADR-008). Writing: a `DateTimeInterface` becomes
`format($format)`, converted to `timezone` first when set; the date given
is not modified. Reading: a string is parsed with `'!' . $format`, so
fields the format lacks are zero; any parser warning or error leaves it
unchanged (`2026-02-30`, trailing text, a missing field), and so does a
NUL byte. A string
without an offset is read in `timezone`, UTC unless set; with
`timezone`, the date is converted to it. The result is `class`
(`createFromInterface()`). Other values are unchanged.

**`enum`**. Writing: a backed case becomes its value, a pure case its
name. Reading: the case of `enum_class` whose value (backed) or name
(pure) is identical to the value: `2` reads as `Level::High`, `"2"` does
not; `"pro"` reads as `Plan::Pro`, `"Pro"` does not. Other values are
unchanged.

**`object_to_array`**. Writing: an object other than a date or an enum
case becomes `get_object_vars()` read from outside its class — public,
initialized properties, hooks run, private and protected never; with
`deep`, objects in those properties and in arrays at any depth become
maps too, dates and enum cases staying objects. An object graph with a
cycle is unchanged; one object reached twice without a cycle is copied
twice. Reading (only with `class`): a map becomes `new class(...)` with
the entries that name constructor parameters as named arguments
(variadic parameters excluded; other entries ignored), type-checked in
strict mode; a map that does not fit (a missing argument, a value of
another type) is unchanged; other exceptions of the constructor
propagate. Other values are unchanged.

**`uuid`**. A UUID is 32 hexadecimal digits, all hyphenated as 8-4-4-4-12
or none, optionally in braces or after `urn:uuid:` (any case); version
and variant are not checked. Writing: a UUID string, or an object whose
string form is one (`Stringable`), becomes the canonical form — 36
lowercase characters, hyphenated. Reading: a UUID string becomes the
canonical string, or `class::fromString(canonical)` with `class`. Other
values are unchanged.

## 2. Types (`Core\Rule\Type`)

| Alias | Name | Parameters |
|---|---|---|
| `bool_to_string` | `type.bool_to_string` | `true_value` (`true`), `false_value` (`false`); different ignoring case |
| `int_to_string` | `type.int_to_string` | — |
| `float_to_string` | `type.float_to_string` | `precision` (int ≥ 0) |
| `null_to_default` | `type.null_to_default` | `default` (string, int, float or bool; `''`) |

| Rule | Writing | Reading | Unchanged |
|---|---|---|---|
| `bool_to_string` | true and false as the two words | either word, ignoring case (`mb_strtolower`) | other values and words |
| `int_to_string` | decimal (`-42`) | a string equal to `(string) (int) $value`: decimal, no sign but `-`, no leading zero, in range | `"042"`, `"+42"`, `" 42"`, `"-0"`, `"4.2e1"`, `"9223372036854775808"` |
| `float_to_string` | finite floats: the shortest text that reads back as the same float, in the form of `var_export()` and whatever `serialize_precision` is (`0.1`, `3.0`, `1.0E+25`, `-0.0`); with `precision`, `number_format()` rounded half away from zero, `.` as separator, no thousands separator | strings matching `\A-?(\d+(\.\d*)?|\.\d+)([eE][-+]?\d+)?\z` that give a finite float | INF, NAN, ints; `" 1.5"`, `"1,5"`, `"+1.5"`, `"0x1A"`, `"1e999"` |
| `null_to_default` | null as `default` | a value identical to `default` as null | other values |

## 3. Collections (`Core\Rule\Collection`)

| Alias | Name | Parameters | Writing | Reading |
|---|---|---|---|---|
| `sort_keys` | `collection.sort_keys` | `recursive` (false) | maps sorted by key with `SORT_STRING` (byte order: `10` before `9` before `B` before `a`); lists keep their order; with `recursive`, nested arrays too | unchanged |
| `unique_values` | `collection.unique_values` | — | values identical to an earlier one dropped, the first kept: `1`, `"1"`, `1.0` and `true` are four values, `-0.0` and `0.0` one, NAN never repeats; in a list of more than 100 values the repeats are found through a hash with a random key, and an array is compared only with those of the same hash, so the time grows with the size of the list and not with its square (except for arrays whose first 100,000 values are the same or that differ only in a NAN: they are compared one by one); a list is reindexed, a map keeps its keys | unchanged |
| `compact` | `collection.compact` | — | entries that are null or `''` dropped (`false`, `0`, `"0"`, `[]` stay); a list is reindexed, a map keeps its keys; nested arrays are not walked | unchanged |

Non-arrays are unchanged.

## 4. Key Formats (`Core\Rule\Format`)

| Alias | Name | Parameters | Writing | Reading |
|---|---|---|---|---|
| `snake_case_keys` | `format.snake_case_keys` | `recursive` (false) | string keys to snake_case | string keys to camelCase |
| `camel_case_keys` | `format.camel_case_keys` | `recursive` (false) | string keys to camelCase | string keys to snake_case |
| `prefix_keys` | `format.prefix_keys` | `prefix` (non-empty string, required) | `prefix` before every key | `prefix` taken off the keys that start with it |

Words break at anything that is not a letter, a mark or a digit, and at
case changes (`userName`, `HTTPServer` → `HTTP`, `Server`,
`address2Line` → `address2`, `Line`), in UTF-8 (ADR-005). snake_case is
the words lowercased and joined by `_`; camelCase is the first word
lowercased and the others capitalized. Integer keys, and keys without
letters or digits, keep their names. `prefix_keys` compares keys as
strings, so integer keys take part (`0` becomes `user_0`, and back). With
`recursive`, nested arrays are renamed too. When two entries of one
array would get one key, the value is unchanged. Non-arrays are
unchanged.

## 5. Filters (`Core\Rule\Filter`)

| Alias | Name | Parameters | Both directions |
|---|---|---|---|
| `whitelist_keys` | `filter.whitelist_keys` | `keys` (a list of strings and integers, required) | only the entries whose key is listed, in their order |
| `blacklist_keys` | `filter.blacklist_keys` | `keys` (the same) | without the entries whose key is listed |
| `default_values` | `filter.default_values` | `defaults` (an array, required) | `$value + $defaults`: missing keys added after the array's own; present keys, null included, kept |

Non-arrays are unchanged. `keys` given as a map, or holding another
type, throws 3605.
