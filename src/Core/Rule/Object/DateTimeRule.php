<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Object;

use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\DateValue;
use KaririCode\Normalizer\Exception\InvalidRuleException;

// ── Rule: DateTimeRule ───────────────────────────────────────────────
// Dates to strings of a format, and strings of that format to dates.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes a DateTimeInterface as a string in 'format' ('Y-m-d\TH:i:s.uP'
 * unless set: RFC 3339 with microseconds, so the instant and the offset
 * survive a round trip) and reads strings in that format back, strictly,
 * into a DateTimeImmutable or into 'class' (DateTimeImmutable, DateTime
 * or a subclass of either). With 'timezone', dates are converted to that
 * zone both ways; without it, a date keeps its zone and a string without
 * an offset is read as UTC. Other values, and strings that do not match
 * the format exactly, are returned unchanged.
 *
 * Preconditions: 'format' is a non-empty date format; 'timezone' is a
 * time zone identifier; 'class' names DateTimeImmutable, DateTime or a
 * subclass of either.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none; the date given is never modified.
 *
 * Example:
 *
 *     ['createdAt' => [['datetime', ['timezone' => 'UTC']]]]
 *
 * References: ADR-002; ADR-008; SPEC-002 §1.
 *
 * @internal
 */
final readonly class DateTimeRule implements NormalizationRule
{
    private const string FORMAT = 'Y-m-d\TH:i:s.uP';

    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $format = self::format($context);
        $zone = $context->hasParameter('timezone') ? DateValue::zone($context) : null;

        if (!$value instanceof DateTimeInterface) {
            return $value;
        }

        $date = DateTimeImmutable::createFromInterface($value);

        return ($zone === null ? $date : $date->setTimezone($zone))->format($format);
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        $format = self::format($context);
        $zone = DateValue::zone($context);
        $class = self::target($context);
        $date = is_string($value) ? DateValue::parse(value: $value, format: $format, zone: $zone) : null;

        if ($date === null) {
            return $value;
        }

        return $class::createFromInterface(self::converted(date: $date, zone: $zone, context: $context));
    }

    #[\Override]
    public function name(): string
    {
        return 'object.datetime';
    }

    private static function format(NormalizationContext $context): string
    {
        $format = $context->stringParameter('format', self::FORMAT);

        return $format !== '' ? $format : throw InvalidRuleException::invalidParameter(field: $context->field, parameter: 'format', expected: 'a non-empty date format');
    }

    /**
     * @return class-string<DateTimeImmutable>|class-string<DateTime>
     */
    private static function target(NormalizationContext $context): string
    {
        $class = $context->stringParameter('class', DateTimeImmutable::class);

        if (is_a(object_or_class: $class, class: DateTimeImmutable::class, allow_string: true) || is_a(object_or_class: $class, class: DateTime::class, allow_string: true)) {
            return $class;
        }

        throw InvalidRuleException::invalidParameter(field: $context->field, parameter: 'class', expected: 'DateTimeImmutable, DateTime or a subclass of either');
    }

    private static function converted(DateTimeImmutable $date, DateTimeZone $zone, NormalizationContext $context): DateTimeImmutable
    {
        return $context->hasParameter('timezone') ? $date->setTimezone($zone) : $date;
    }
}
