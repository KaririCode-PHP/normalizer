# ADR-006: The Observer, the Contract Processor and ServiceProvider

## Status

Accepted — V3.2.0

## Date

2026-12-02

## Context

The `main` branch declared two event classes that nothing emitted,
offered a `ProcessorBridge` for kariricode/processor-pipeline and built
services through factory methods on its provider. Pipelines in the ecosystem take
kariricode/contract `Processor`s; containers implement kariricode/contract
`BindableContainer`.

### Prior Art

- kariricode/contract 2.12: `Processor`, `DI\ServiceProvider`,
  `DI\BindableContainer`.
- kariricode/serializer ADR-006 and kariricode/transformer ADR-006: the
  same three integrations.

## Decision

- The engine takes an optional observer (`?Closure`) and calls it with a
  `NormalizationStartedEvent` (the fields of the map, the operation, a
  timestamp) after the map is checked, and a
  `NormalizationCompletedEvent` (the result, the operation, the duration
  in milliseconds, monotonic) after the last field. `Operation` is a
  pure enum, `Normalize` or `Denormalize`.
- `NormalizationProcessor` and `DenormalizationProcessor` implement the
  contract `Processor` with an engine and a map: an array of fields in,
  the converted array out; anything else throws
  `UnsupportedInputException`.
- `NormalizerServiceProvider` implements the contract `ServiceProvider`
  and binds, as singletons, the registry (the defaults), the engine (that
  registry, the configuration and the observer) and the
  `AttributeNormalizer` (the container's `PropertyInspector` and
  `PropertyChangeApplier`). A binding of the wrong type throws
  `ConfigurationException`.

## Consequences

### Positive

- The normalizer composes with the serializer, sanitizer, validator and
  transformer in one pipeline, and registers like the other components.

### Negative

- The completed event holds the data: observers must not log it as it
  is.

## Alternatives Considered

- **A PSR-14 dispatcher dependency:** the closure needs none, and a
  dispatcher fits behind it in one line.

## References

- KaririCode Specification V4.3.3 §31; ARFA 1.3 P5.
- SPEC-001 §8, §9.
