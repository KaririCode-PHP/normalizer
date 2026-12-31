# KaririCode\Normalizer — Documentation

## Architecture

```text
array of fields + rule map ─────────────► NormalizerEngine::normalize(data, map)
                                             │  every definition resolved and checked first (RuleRegistry, InvalidRuleException)
object + #[Normalize] ─► AttributeNormalizer │  NormalizationStartedEvent ─► observer
   PropertyInspector (kariricode/contract)   │  per field present: rules in order, RuleContext (field, data, parameters)
   AttributeRules (the handler) ─────────────┤  NormalizationResult (original, converted, FieldChange per change)
                                             └  NormalizationCompletedEvent ─► observer

plain array + the same map ─────────────► NormalizerEngine::denormalize(data, map)
                                             │  per field present, last field first: each rule's inverse, last rule first
array ─► AttributeNormalizer::denormalize ───┤  declared properties only, PropertyType (no coercion)
   PropertyChangeApplier ─► a copy ◄─────────┘  DenormalizedObject (the copy, the result)

rules: Object (datetime, enum, object_to_array, uuid), Type (bool, int, float, null), Collection (sort_keys, unique_values, compact),
       Format (snake_case_keys, camel_case_keys, prefix_keys), Filter (whitelist_keys, blacklist_keys, default_values)
kariricode/processor-pipeline ─► NormalizationProcessor, DenormalizationProcessor (contract Processor)
kariricode/contract container ─► NormalizerServiceProvider: registry, engine, AttributeNormalizer
```

## Index

| Document | Subject |
|---|---|
| [ADR-001](adr/ADR-001-rules-registry-and-checked-maps.md) | Rules behind a registry; aliases and definitions checked before the data, parameter values when the rule runs |
| [ADR-002](adr/ADR-002-plain-forms-both-ways.md) | Every rule both ways; unchanged when not convertible; the map run backwards |
| [ADR-003](adr/ADR-003-attributes-through-the-inspection-ports.md) | Opt-in `#[Normalize]` through the kariricode/contract Inspection ports; type-checked copies |
| [ADR-004](adr/ADR-004-error-codes-and-families.md) | Error codes NRM 3600–3699 on the exception families |
| [ADR-005](adr/ADR-005-keys-without-lost-entries.md) | Key cases and prefixes that never lose an entry |
| [ADR-006](adr/ADR-006-observer-and-contract-integrations.md) | The observer, the contract Processor and ServiceProvider |
| [ADR-007](adr/ADR-007-toolchain-through-kcode.md) | Quality gates through KaririCode Devkit 1.3.1 |
| [ADR-008](adr/ADR-008-dates-read-strictly.md) | Dates with microseconds, read strictly in a known zone |
| [ADR-009](adr/ADR-009-specification-4.8.1-failures-and-a-normalize-lane.md) | Specification 4.8.1: one rule per named constructor, typed failure data, a normalize lane |
| [ADR-010](adr/ADR-010-fields-run-in-the-order-of-the-map.md) | Fields run in the order of the map, each on what the ones before it left (extends ADR-002) |
| [SPEC-001](spec/SPEC-001-normalization-engine.md) | The engine: rules, context, registry, results, attributes, events, integrations |
| [SPEC-002](spec/SPEC-002-rule-reference.md) | The 17 rules |
| [QD-V4120-COMPLIANCE](quality/QD-V4120-COMPLIANCE.md) | Gate results of 4.4.0 against Specification 4.12.0 |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Gate results of 4.3.0 against Specification 4.11.0 |
| [QD-V480-COMPLIANCE](quality/QD-V480-COMPLIANCE.md) | Measured gate results of 4.2.0 against Specification 4.8.1 |
| [QD-V460-COMPLIANCE](quality/QD-V460-COMPLIANCE.md) | Measured gate results of 4.0.0 against Specification 4.6 |
| [QD-V433-COMPLIANCE](quality/QD-V433-COMPLIANCE.md) | Quality record against Spec V4.3.3 |
