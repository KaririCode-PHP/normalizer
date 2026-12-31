# ADR-010: Reject overlapping field paths

## Status

Proposed

## Date

2026-12-31

## Context

Rules read the original input. When a map also writes a parent, the
parent can overwrite a converted child. In the other order a child
can restore a key removed by a filter on the parent.

### Prior Art

ADR-001 checks the whole map before emitting events. SPEC-001 §4 gives
literal top-level keys priority over dotted traversal.

## Decision

Reject a path whose ancestor is also in the map with
`InvalidRuleException` (3603) while building the plan, in both directions.
Check complete segments, not text prefixes. A dotted key present at the
top level names an independent field, not a descendant or an ancestor.

## Consequences

### Positive

Declaration order cannot silently undo a conversion. Rules still see
the input as supplied, and a rejected map emits no events.

### Negative

Callers using overlapping paths must split their map into two calls
and choose which transformation runs first.

## Alternatives Considered

Reading previous conversions would make behavior depend on declaration
order and change what rules see in the context. Sorting by depth would
still let a write restore a previously removed key.

## References

- ADR-001, ADR-002 and SPEC-001 §§3–4
- [Issue #14](https://github.com/KaririCode-PHP/normalizer/issues/14)
