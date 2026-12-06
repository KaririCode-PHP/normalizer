# ADR-003: `#[Normalize]` through the kariricode/contract Inspection Ports

## Status

Accepted — V3.2.0

## Date

2026-12-02

## Context

The `main` branch required kariricode/property-inspector ^2.0 and used
its concrete classes. `denormalize(data, class)` built the class without
its constructor and wrote every key of the data that named a property
through reflection: run against property-inspector 2.1.0,
`['age' => '41', 'isAdmin' => true, 'role' => 'admin']` set the
undeclared `isAdmin` and the private `role` as well as the declared
`age`. Reflection converts in coercive mode (`"41"` becomes 41 for an
int property) and threw an uncoded `TypeError` where it could not.

### Prior Art

- kariricode/contract 2.12: `PropertyInspector`,
  `PropertyAttributeHandler` and `PropertyChangeApplier`, implemented by
  kariricode/property-inspector 3 (its ADR-006 and ADR-008: changes are
  applied to a copy).
- kariricode/serializer ADR-003: opt-in attributes through the same
  ports, payloads into type-checked copies.

## Decision

- `#[Normalize(...rules)]` opts a property in, with its rules given
  positionally (named arguments throw `InvalidRuleException`); a
  property without rules is carried as it is. The attribute repeats;
  its rules add up in order.
- `AttributeNormalizer` takes a `PropertyInspector` and a
  `PropertyChangeApplier` from kariricode/contract;
  kariricode/property-inspector is suggested, not required.
- `normalize(object)` normalizes the declared properties' values with
  the engine. `denormalize(array, target)` keeps the keys of declared
  properties only, runs the rules backwards and writes each value into a
  copy of the target through the applier; the target itself comes back
  when nothing applies.
- The target's declarations are read by reflection on its class,
  without values (`AttributeRules::of()`): the inspector hands values and
  refuses an annotated property that is not initialized, and a target is
  often an empty instance whose typed properties are not (amended
  2026-12-06; until then a target without defaults was refused).
- Before a value is written, `PropertyType` checks it against the
  property's settable type as strict_types would (an int fits int and
  float, a string fits string only, a class type takes its instances).
  A value that does not fit, or that the applier rejects, throws
  `PropertyMismatchException` with the property and the value's type.
  The check never converts: converting is the rules' job.

## Consequences

### Positive

- Data cannot set a property that was not declared (mass assignment),
  and cannot change a property's type through coercion.
- Readonly DTOs work; the target is never modified.

### Negative

- Applications need an implementation of the ports
  (kariricode/property-inspector 3 or their own).
- An enum property takes only a case: map values to cases with `enum`.

## Alternatives Considered

- **Read the target through the inspector:** it requires initialized
  annotated properties, which an empty target does not have.
- **Write through reflection directly:** coercive, and impossible for
  readonly properties.
- **Convert while checking (enum values to cases):** a second place
  that converts, outside the rules; kariricode/serializer does it, this
  package keeps conversion in the rules.

## References

- KaririCode Specification V4.3.3 §30, §31.
- OWASP ASVS 5.0 V15.3.3.
- SPEC-001 §7.
