<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Collection;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

// ── Rule: UniqueValuesRule ───────────────────────────────────────────
// Arrays without repeated values, compared strictly.
// ─────────────────────────────────────────────────────────────────────

/**
 * Drops each value identical (===) to an earlier one, keeping the first:
 * 1, "1" and 1.0 are three values, -0.0 and 0.0 one, NAN never repeats.
 * A list stays a list; a map keeps the keys of the values it keeps.
 * Scalars are compared through a hash, so long lists stay linear;
 * arrays and objects are compared one by one, objects by identity. denormalize() returns the
 * value unchanged: the repeats are not recorded. Other values are
 * returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['tags' => ['unique_values']]
 *
 * References: ADR-002; SPEC-002 §3.
 *
 * @internal
 */
final readonly class UniqueValuesRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $seen = [];
        $others = [];
        $unique = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($value as $key => $item) {
            $identity = self::identity($item);

            if (self::repeated(item: $item, identity: $identity, seen: $seen, others: $others)) {
                continue;
            }

            if ($identity === null) {
                array_push($others, $item);
            } else {
                $seen += [$identity => $identity];
            }

            $unique += [$key => $item];
        }

        return array_is_list($value) ? array_values($unique) : $unique;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'collection.unique_values';
    }

    /**
     * A string that two scalars share exactly when they are identical
     * (var_export() tells 1, "1", 1.0 and true apart, and -0.0 is 0.0),
     * or null for arrays, objects and NAN.
     */
    private static function identity(mixed $value): ?string
    {
        return match (true) {
            is_float($value) && is_nan($value) => null,
            $value === 0.0 => '0.0',
            is_scalar($value), $value === null => var_export($value, true),
            default => null,
        };
    }

    /**
     * Whether the value is identical to one kept already: scalars by
     * their identity, arrays and objects one by one; NAN, identical to
     * nothing, never is.
     *
     * @param array<string, string> $seen
     * @param list<mixed>           $others
     */
    private static function repeated(mixed $item, ?string $identity, array $seen, array $others): bool
    {
        return match (true) {
            $identity !== null => isset($seen[$identity]),
            is_array($item), is_object($item) => in_array(needle: $item, haystack: $others, strict: true),
            default => false,
        };
    }
}
