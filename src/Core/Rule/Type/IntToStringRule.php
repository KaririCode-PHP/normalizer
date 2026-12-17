<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

// ── Rule: IntToStringRule ────────────────────────────────────────────
// Integers to decimal strings, and decimal strings back to integers.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes an int in decimal and reads back only the strings it writes:
 * "-42" becomes -42, while "042", "+42", " 42", "4.2e1" and integers
 * past PHP's range are returned unchanged instead of being cast. Other
 * values are returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['quantity' => ['int_to_string']]
 *
 * References: ADR-002; SPEC-002 §2.
 *
 * @internal
 */
final readonly class IntToStringRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        return is_int($value) ? (string) $value : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return is_string($value) && (string) (int) $value === $value ? (int) $value : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'type.int_to_string';
    }
}
