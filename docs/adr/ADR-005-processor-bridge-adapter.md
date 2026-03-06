# ADR-005: ProcessorBridge Adapter Pattern

**Status:** Accepted
**Date:** 2026-03-06
**Component:** KaririCode\\Normalizer V3.2

## Context

The `kariricode/transformer` pipeline uses a `Processor` contract with a `process(array, array)`
signature. The normalizer must integrate into that pipeline without coupling its internals
to the transformer's types.

## Decision

`ProcessorBridge` is a thin adapter implementing the transformer's `Processor` contract.
It receives a `NormalizerEngine` via constructor injection and delegates the `process()`
call to `$engine->normalize()`. No transformer types are imported into the normalizer core.

## Consequences

- Normalizer core remains dependency-free from transformer.
- Integration requires only the bridge class; no changes to the engine or rules.
- Bridge lives in `src/Integration/` to communicate its ecosystem-glue nature.
