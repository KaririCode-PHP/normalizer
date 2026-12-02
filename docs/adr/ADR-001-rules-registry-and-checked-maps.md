# ADR-001: Rules behind a Registry, Rule Maps Checked before the Data

## Status

Accepted — V3.2.0

## Date

2026-12-02

## Context

The `main` branch resolved rules lazily: a definition was looked at when
its field was reached, a missing parameter was read as a default
(`getParameter('precision', 2)`) and a parameter of the wrong type was
cast where it was used (`(bool) $context->getParameter('deep', true)`).
A typo in a rule map surfaced only when the data happened to contain the
field, and a wrong parameter changed the output silently.

### Prior Art

- Symfony Serializer: normalizers are services chosen per value by
  `supportsNormalization()`; their options travel in an untyped context
  array.
- kariricode/validator, kariricode/sanitizer and kariricode/transformer
  ADR-001: rules behind a registry, definitions checked before the data,
  parameters read through typed readers.

## Decision

- Rules implement `NormalizationRule` (`normalize()`, `denormalize()`,
  `name()`) and are registered under aliases in a `RuleRegistry`;
  `InMemoryRuleRegistry::withDefaults()` registers the 17 built-in rules.
  An alias is registered once and is never empty.
- A rule map gives each field a list of definitions: an alias, a
  `NormalizationRule`, or `[alias or rule, parameters]` with parameters
  keyed by name. The engine resolves every definition of the map before
  the started event and before the first rule runs; anything else throws
  `InvalidRuleException` naming the field.
- Rules read their parameters through the context's typed readers
  (`stringParameter()`, `intParameter()`, `boolParameter()`,
  `arrayParameter()`), which throw on a missing or mistyped parameter,
  and they read them before they look at the value, so a mistake
  surfaces whatever the data.
- Rules hold no state: one instance serves every field and request.

## Consequences

### Positive

- A wrong map fails on the first call, in tests, not on the first
  request that carries the field.
- Parameters mean what they say: `'deep' => 'no'` is an error, not true.

### Negative

- A parameter a direction does not use is checked only in the direction
  that uses it (`enum_class` on reading, `class` of `datetime` on
  reading).

## Alternatives Considered

- **`supports*()` methods:** let a rule decline a value, but split one
  decision across two methods and hide which rule ran; a rule now
  returns what it cannot convert unchanged (ADR-002).
- **Untyped parameters with defaults:** the behaviour of the `main`
  branch; mistakes pass silently.

## References

- KaririCode Specification V4.3.3 §5, §19, §30.
- SPEC-001 §3–§5.
