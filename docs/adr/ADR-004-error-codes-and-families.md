# ADR-004: Error Codes NRM 3600–3699 on the Exception Families

## Status

Accepted — V3.2.0

## Date

2026-12-02

## Context

The `main` branch threw `NormalizationException` and
`InvalidRuleException` without codes or families, with aliases quoted
as they came, and let `TypeError`s from reflection through.
KaririCode Specification V4.3.3 §8 gives every component a block of
error codes registered in kariricode/exception's CODE-BLOCKS.md, and
every exception a family from kariricode/contract.

### Prior Art

- kariricode/exception 2.0: `ErrorCode` tables, `CodeBlock`, family
  bases (`ConfigurationException`, `ValidationException`) and identifier
  quoting.
- kariricode/serializer ADR-004: SER 3500–3599, claimed the same way.

## Decision

- `NormalizerCode` (prefix NRM) holds the codes, in the lowest free
  block of 100 after SER: 3601–3606 rules, definitions and attribute
  arguments; 3620 bindings; 3630–3631 properties and attributes; 3640
  integrations.
- Exceptions implement the marker `NormalizerException`, extend a
  kariricode/exception base and are built only through named
  constructors: `InvalidRuleException`, `ConfigurationException`,
  `InvalidAttributeException` (Configuration), `PropertyMismatchException`
  and `UnsupportedInputException` (Validation).
- Messages start with `[NRM_<code>]` and name fields, aliases,
  parameters, properties and types; identifiers are quoted through
  kariricode/exception (control characters neutralized, cut at 128
  characters). No value appears in a message.
- `NormalizerCode` is the only backed enum: kariricode/exception reads
  its values (E-003).

## Consequences

### Positive

- Callers tell setup errors (Configuration) from data errors
  (Validation) by family, and find each code's meaning in one table.
- Logs of exception messages carry no client data.

### Negative

- The block stays claimed on kariricode/exception's main until a
  release lists it; `CodeBlockRegistryTest` checks that the installed
  registry leaves it free in the meantime.

## Alternatives Considered

- **SPL exceptions:** no code, no family.
- **One exception class:** callers could not tell a wrong map from a
  wrong value.

## References

- KaririCode Specification V4.3.3 §8, E-003.
- kariricode/exception CODE-BLOCKS.md.
- SPEC-001 §10.
