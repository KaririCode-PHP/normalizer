# ADR-005: Key Cases and Prefixes that Never Lose an Entry

## Status

Accepted — V3.2.0

## Date

2026-12-02

## Context

`snake_case_keys`, `camel_case_keys` and `prefix_keys` on the `main`
branch wrote each renamed key into a new array, so two keys that got
one name (`userName` and `user_name`; `user_name` and `name` when
stripping `user_`) left only the later entry. Words were split with
ASCII-only patterns.

### Prior Art

- Symfony Serializer `CamelCaseToSnakeCaseNameConverter`.
- kariricode/transformer ADR-005: word boundaries by Unicode general
  categories.

## Decision

- `Core\Words` splits keys into words at anything that is not a letter,
  a mark or a digit, and at case changes (`userName`, `HTTPServer`,
  `address2Line`), in UTF-8; `Core\Keys::snake()` and `camel()` join
  them. A key without letters or digits keeps its name; integer keys
  keep theirs.
- `Core\Keys::renamed()` renames every key of an array, nested arrays
  too with `recursive`, and returns null when two entries of one array
  would get one key; the rules then return the value unchanged
  (ADR-002).
- `snake_case_keys` reads back to camelCase and `camel_case_keys` to
  snake_case; `prefix_keys` puts `prefix` on every key, compared as
  strings, and takes it off the keys that start with it.

## Consequences

### Positive

- No entry is ever dropped by renaming; the collision is visible as an
  unconverted map.
- Round trips are exact for keys that were in the other case already.

### Negative

- Keys that are in neither case round-trip to the case of the rule
  (`userID` becomes `user_id`, then `userId`).
- A map with a collision is not renamed at all.

## Alternatives Considered

- **Last entry wins:** the behaviour of the `main` branch; data is lost
  silently.
- **Throw on collision:** a data problem would become a setup error
  (ADR-002).

## References

- KaririCode Specification V4.3.3 §19.
- Unicode Standard, general categories L, M, N.
- SPEC-002 §4.
