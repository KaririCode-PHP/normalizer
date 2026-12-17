<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Exception\InvalidRuleException;

// ── Rule: NullToDefaultRule ──────────────────────────────────────────
// Null to a default scalar, and that scalar back to null.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes null as 'default' (the empty string unless set) and reads a
 * value identical to 'default' back as null, so an optional field keeps
 * a plain form that formats without null can hold. Other values are
 * returned unchanged.
 *
 * Preconditions: 'default' is a string, an int, a float or a bool.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['nickname' => [['null_to_default', ['default' => '']]]]
 *
 * References: ADR-002; SPEC-002 §2.
 *
 * @internal
 */
final readonly class NullToDefaultRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $default = self::default($context);

        return $value ?? $default;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value === self::default($context) ? null : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'type.null_to_default';
    }

    private static function default(NormalizationContext $context): string|int|float|bool
    {
        /** @var mixed $default Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $default = $context->parameter('default', '');

        return is_scalar($default)
            ? $default
            : throw InvalidRuleException::defaultNotAScalar(field: $context->field, givenType: get_debug_type($default));
    }
}
