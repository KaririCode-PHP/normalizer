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
 * Scalars and objects are indexed by identity, arrays by their keys
 * and the identities of their immediate values. denormalize() returns the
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
        $arrays = [];
        $unique = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                // Never serialize application objects or follow recursive references.
                // Nested arrays share a bucket; strict comparison decides equality.
                $bucket = serialize(array_map(self::identity(...), $item));

                if (isset($arrays[$bucket]) && in_array(needle: $item, haystack: $arrays[$bucket], strict: true)) {
                    continue;
                }

                $arrays[$bucket][] = $item;
            } elseif (($identity = self::identity($item)) !== null) {
                if (isset($seen[$identity])) {
                    continue;
                }

                $seen[$identity] = $identity;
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
     * A string that two scalars or objects share exactly when they are identical
     * (var_export() tells 1, "1", 1.0 and true apart, and -0.0 is 0.0),
     * or null for arrays, resources and NAN.
     */
    private static function identity(mixed $value): ?string
    {
        return match (true) {
            is_float($value) && is_nan($value) => null,
            $value === 0.0 => '0.0',
            is_object($value) => 'object:' . spl_object_id($value),
            is_scalar($value), $value === null => var_export($value, true),
            default => null,
        };
    }
}
