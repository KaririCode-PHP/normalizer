<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Exception\InvalidRuleException;

// ── Core: DateValue ──────────────────────────────────────────────────
// Parses dates strictly, and reads the time zone of a rule.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads a date written in a DateTime format, strictly: fields the format
 * does not name are zero instead of the current time, a date PHP would
 * otherwise move (31/02, hour 25), one followed by other characters or
 * text with a NUL byte is not a date, and the date is read in the given time zone unless it
 * names its own. It also reads the 'timezone' parameter (UTC unless set)
 * as a DateTimeZone.
 *
 * Preconditions: the format uses DateTimeImmutable::createFromFormat()
 * letters.
 *
 * Thread-safety: stateless; parse() reads the last parse errors right
 * after its own call.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\DateValue;
 *
 * $utc = new DateTimeZone('UTC');
 *
 * assert(DateValue::parse('28/02/2026', 'd/m/Y', $utc)?->format('Y-m-d H:i') === '2026-02-28 00:00');
 * assert(DateValue::parse('31/02/2026', 'd/m/Y', $utc) === null);
 * ```
 *
 * References: PHP manual, DateTimeImmutable::createFromFormat(); ADR-008; SPEC-002 §1.
 *
 * @api
 */
final class DateValue
{
    public static function parse(string $value, string $format, DateTimeZone $zone): ?DateTimeImmutable
    {
        // PHP throws ValueError for a NUL byte instead of reporting a parse error.
        if (str_contains($value, "\0")) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat(format: '!' . $format, datetime: $value, timezone: $zone);

        return $date !== false && DateTimeImmutable::getLastErrors() === false ? $date : null;
    }

    public static function zone(NormalizationContext $context): DateTimeZone
    {
        $timezone = $context->stringParameter('timezone', 'UTC');

        try {
            // PHP throws ValueError, not an Exception, for a NUL byte.
            if ($timezone !== '' && !str_contains($timezone, "\0")) {
                return new DateTimeZone($timezone);
            }
        } catch (Exception) {
            // A name DateTimeZone does not know fails like an empty one, below.
        }

        throw InvalidRuleException::timezoneInvalid($context->field);
    }
}
