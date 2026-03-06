# ADR-003: Normalization Context Immutability

**Status:** Accepted
**Date:** 2026-03-06
**Component:** KaririCode\\Normalizer V3.1

## Context

Rules receive a `NormalizationContext` to read field-specific parameters (e.g. the `format`
for `DateTimeRule`). Mutable context would allow rules to pollute each other's state when
the engine processes multiple fields sequentially.

## Decision

`NormalizationContextImpl` is a `final readonly class` using a **builder pattern**: each
`with*()` method returns a new instance. The engine calls `create()->withField()->withParameters()`
before each rule invocation, guaranteeing per-rule isolation.

## Consequences

- Zero risk of cross-field parameter leakage.
- Context objects are cheap (value types with minimal allocation).
- Enables safe parallel processing in future Level 2 implementations.
