# ADR-010: Fields Run in the Order of the Map

## Status

Accepted — V4.4.0; extends ADR-002 (the way back reverses the fields too)

## Date

2026-12-31

## Context

Each field of a map read the input as it came and wrote its result into one
copy. A map could therefore not name a field and a field inside it, such as
`order` and `order.id` (#14):

- With the inner field first, the result of the outer one replaced its own.
- With the outer field first, the inner one put back a key that the outer
  one had removed: after `blacklist_keys` on `user`, a rule on
  `user.password` wrote the password again.

Nothing told the caller. The README and SPEC-001 asked for two calls.

### Prior Art

- The rules of one field already are a sequence: each receives the output of
  the one before it, and `denormalize()` runs them backwards (ADR-002).
- kariricode/transformer has the same limit and asks for two calls as well
  (its SPEC-001 §4).

## Decision

- The fields of a map run in its order, and each reads what the ones before
  it left.
- A field that is not there at its turn is left out, whether the input did
  not have it or an earlier field removed it. A removed key stays removed.
- `denormalize()` runs the whole map backwards: the last field first, and in
  each field the last rule first. So a map undoes itself, whatever the order
  of its fields.
- `NormalizationContext::$data` stays the input as it came.

## Consequences

### Positive

- One map writes an object and a date inside it, and reads both back: `order`
  through `object_to_array`, then `order.paidAt` through `datetime`.
- No map that was accepted is refused, and a map whose fields do not overlap
  gives the same result as before.

### Negative

- Where fields overlap, their order decides. After a rule that renames the
  keys of `order`, a later field is `order.paid_at`; under its old name it is
  left out without an error, like any field that is not there.
- `denormalize()` records its changes from the last field to the first.

## Alternatives Considered

- **Refuse a map that names a field and a field inside it** (proposed in #16):
  refuses maps that work, such as `order` before `order.id`. It also has to
  look at the data, because a key can contain a dot itself (SPEC-001 §4): a map
  for flat data would pass with `{"order": 5, "order.id": 9}` and throw when a
  client leaves out `order.id`. A map is checked before the data (ADR-001).
- **Refuse by the names alone:** does not look at the data, but no map could
  name both keys of flat data any more.
- **Sort the map, inner fields first:** changes the order the caller wrote, and
  a field inside an object is not there before `object_to_array` has opened
  it.

## References

- ADR-001, ADR-002; SPEC-001 §2–§4 and §6.
- Issue #14 and pull request #16.
