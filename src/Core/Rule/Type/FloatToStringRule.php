<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Exception\InvalidRuleException;

// ── Rule: FloatToStringRule ──────────────────────────────────────────
// Floats to decimal strings, and decimal strings back to floats.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes a finite float as the shortest string that reads back as the
 * same float, ".0" when integral ("0.1", "3.0", "1.0E+25"), or, with
 * 'precision', rounded half away from zero to that many decimals
 * ("12.50"). No setting of PHP changes the string. denormalize() reads decimal strings, with an optional sign,
 * fraction and exponent, into finite floats. INF, NAN, other values and
 * other strings (" 1.5", "1,5", "0x1A", "1e999") are returned unchanged.
 *
 * Preconditions: 'precision', when set, is an int of 0 or more.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['price' => [['float_to_string', ['precision' => 2]]]]
 *
 * References: ADR-002; SPEC-002 §2.
 *
 * @internal
 */
final readonly class FloatToStringRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $precision = self::precision($context);

        if (!is_float($value) || !is_finite($value)) {
            return $value;
        }

        return $precision === null
            ? self::shortest($value)
            : number_format(num: $value, decimals: $precision, decimal_separator: '.', thousands_separator: '');
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        if (!is_string($value) || preg_match('/\A-?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][-+]?\d+)?\z/', $value) !== 1) {
            return $value;
        }

        $float = (float) $value;

        return is_finite($float) ? $float : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'type.float_to_string';
    }

    /** The text of var_export(), which would leave out digits where serialize_precision is 16 or less. */
    private static function shortest(float $value): string
    {
        $text = sprintf('%.*H', -1, $value);

        return str_contains($text, '.') ? $text : $text . '.0';
    }

    private static function precision(NormalizationContext $context): ?int
    {
        if (!$context->hasParameter('precision')) {
            return null;
        }

        $precision = $context->intParameter('precision');

        return $precision >= 0
            ? $precision
            : throw InvalidRuleException::parameterBelowMinimum(field: $context->field, parameter: 'precision', minimum: 0);
    }
}
