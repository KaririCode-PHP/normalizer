# ADR-001: Rule Registry Pattern

**Status:** Accepted
**Date:** 2026-03-06
**Component:** KaririCode\\Normalizer V3.1

## Context

The normalizer must support 17 built-in bidirectional rules without coupling the engine to
concrete implementations. The engine resolves rules by a short alias at runtime, allows
custom rules to be registered, and must operate without a DI container.

## Decision

Use an alias-based in-memory registry implementing `RuleRegistry`:

```php
interface RuleRegistry
{
    public function register(string $alias, NormalizationRule $rule): void;
    public function resolve(string $alias): NormalizationRule;
    public function has(string $alias): bool;
    public function aliases(): array;
}
```

`InMemoryRuleRegistry` holds an `array<string, NormalizationRule>` map. `NormalizerServiceProvider`
pre-registers all 17 built-in rules using category-prefixed aliases (e.g. `datetime`, `enum`, `bool_to_string`).

## Alternatives Considered

- **Format-keyed registry**: Rejected — rules don't self-identify by format.
- **DI container binding**: Rejected — library must be container-agnostic (ARFA zero-dep).

## Consequences

- Any rule can be registered under any alias; aliases are unique per registry.
- Custom rules integrate by calling `$registry->register('my.rule', new MyRule())`.
- Engine is decoupled from concrete rule classes.
