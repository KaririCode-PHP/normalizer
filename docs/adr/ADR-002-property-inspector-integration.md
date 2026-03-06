# ADR-002: Property Inspector Integration

**Status:** Accepted
**Date:** 2026-03-06
**Component:** KaririCode\\Normalizer V3.2

## Context

The attribute-driven API (`#[Normalize]`) requires scanning DTO properties for annotations
at runtime. Raw `ReflectionClass` usage in every call would incur per-request overhead and
duplicate logic already solved in the ecosystem.

## Decision

Delegate all attribute scanning and property iteration to `kariricode/property-inspector`,
which provides reflection caching and a handler pattern (`PropertyAttributeHandler`).

`NormalizeAttributeHandler` implements `PropertyAttributeHandler`, collecting `#[Normalize]`
metadata per field during a single `PropertyInspector::inspect()` call. Results are cached
internally by the inspector for subsequent calls on the same class.

## Consequences

- Reflection cost is paid only once per class per process (not per request).
- Eliminates ~80 lines of reflection boilerplate from the normalizer.
- Adds one ecosystem dependency: `kariricode/property-inspector ^2.0`.
