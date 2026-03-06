# ADR-004: Bidirectional Pipeline Design

**Status:** Accepted
**Date:** 2026-03-06
**Component:** KaririCode\\Normalizer V3.1

## Context

Every serialization pipeline requires both directions: object→portable (normalize) and
portable→object (denormalize). Implementing only `normalize()` forces callers to write
ad-hoc deserialization, defeating type safety.

## Decision

All 17 rules implement both `normalize()` and `denormalize()` as first-class operations
on the `NormalizationRule` interface. `NormalizerEngine` exposes symmetric public methods.
Rules that are only meaningful in one direction return `$value` unchanged in the other
(e.g. `SortKeysRule::denormalize()` is a no-op passthrough).

`supportsNormalization()` and `supportsDenormalization()` allow the engine to skip
semantically unsupported directions without an exception.

## Consequences

- Full round-trip fidelity for all supported types.
- Rules are self-documenting about their directionality via `supports*()` methods.
- Zero silent failures — unsupported inputs pass through unchanged.
