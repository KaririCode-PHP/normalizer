# ADR-002: Every Rule Both Ways, Unchanged when Not Convertible

## Status

Accepted — V3.2.0

## Date

2026-12-02

## Context

A normalizer is used to write values out (to JSON, CSV, a queue, a
cache) and to read them back in. On the `main` branch, several rules
lost information on the way out — dates without microseconds, floats
rounded to two decimals, `unique_values` comparing loosely and dropping
map keys, key rules overwriting entries that got one name — and several
read back more than they wrote: `"012"` as 12, `"9223372036854775808"`
as PHP_INT_MAX, `" 1.5"` and `"1e999"` as floats. `object_to_array` had
no way back. The engine ran a field's rules in the same order in both
directions, so a map of two rules could not be undone.

### Prior Art

- Symfony Serializer: each normalizer has a denormalizer; a value it
  cannot handle is declined through `supportsDenormalization()`.
- kariricode/serializer ADR-002: plain data or a refusal; it leaves
  choosing the forms of dates and objects to this package.

## Decision

- Every rule has both directions. `normalize()` writes the plain form;
  `denormalize()` reads exactly that form back, and the forms an
  application commonly hands in for it (a UUID in braces, a word in
  capitals), never more.
- A value a rule does not handle, or cannot convert, is returned
  unchanged: no cast, no truncation, no partial result. The next stage —
  validation, the property type check (ADR-003) — sees what came in.
- Defaults lose nothing: dates keep microseconds and offset (ADR-008),
  floats the shortest form that reads back as the same float, integers
  read back only from their decimal form in PHP's range.
- `denormalize()` runs a field's definitions in reverse order, each
  through its inverse, so normalizing and denormalizing with one map
  undo each other.
- Rules whose loss cannot be undone (`sort_keys`, `unique_values`,
  `compact`) return the value unchanged on the way back; filters
  (`whitelist_keys`, `blacklist_keys`, `default_values`) do the same in
  both directions.

## Consequences

### Positive

- Round trips are exact for the values each rule handles; the test
  suites check both directions of every rule.
- An unconvertible value is visible downstream instead of being turned
  into a plausible wrong one.

### Negative

- A value left unchanged can reach code that expected the converted
  type; validate after denormalizing.
- Lossless defaults are longer (`2026-12-02T10:30:00.000000+00:00`,
  `0.30000000000000004`); `format` and `precision` choose shorter forms.

## Alternatives Considered

- **Throw on unconvertible values:** turns data problems into setup
  errors and stops a whole map at the first odd field; validation is the
  place to refuse data.
- **Best-effort casts:** the behaviour of the `main` branch; values
  change silently.

## References

- KaririCode Specification V4.3.3 §19, §23.
- OWASP ASVS 5.0 V15.3.5.
- SPEC-002.
