# ADR-008: Dates with Microseconds, Read Strictly in a Known Zone

## Status

Accepted — V3.2.0

## Date

2026-12-02

## Context

`datetime` on the `main` branch wrote `DATE_ATOM`, dropping
microseconds, and read with `DateTimeImmutable::createFromFormat()`
alone: `2026-02-30` became 2 March, a format without a time took the
current time, and strings without an offset took the default time zone
of the PHP process.

### Prior Art

- RFC 3339 §5.6: `time-secfrac` and `time-offset`.
- Symfony Serializer `DateTimeNormalizer`: RFC 3339 by default, a
  configurable format and time zone.
- kariricode/transformer ADR-008: dates read strictly with `!` and
  `getLastErrors()`.

## Decision

- `datetime` writes `Y-m-d\TH:i:s.uP` unless `format` is set: RFC 3339
  with microseconds, so a round trip keeps the instant and the offset.
- Reading goes through `Core\DateValue::parse()`: the format prefixed
  with `!`, so fields it lacks are zero, not now; any warning or error
  from the parser makes the string unconvertible, so it is returned
  unchanged (ADR-002).
- A string without an offset is read in `timezone`, UTC unless set,
  never in the process's default zone. With `timezone`, dates are also
  converted to that zone both ways.
- `class` (DateTimeImmutable unless set) may be DateTime or a subclass
  of either; the date given is never modified.

## Consequences

### Positive

- Round trips are exact to the microsecond; results do not depend on
  `date.timezone`.

### Negative

- Strings carry six fraction digits; set `format` for shorter ones.
- A zone name survives only with `e` in the format; the default keeps
  the offset.

## Alternatives Considered

- **`DATE_ATOM`:** drops microseconds.
- **Lenient parsing:** turns invalid dates into other dates.

## References

- KaririCode Specification V4.3.3 §19.
- RFC 3339 §5.6; PHP manual, `DateTimeImmutable::createFromFormat()`.
- SPEC-002 §1.
