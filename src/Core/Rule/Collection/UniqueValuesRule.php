<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Collection;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\Identity;

// ── Rule: UniqueValuesRule ───────────────────────────────────────────
// Arrays without repeated values, compared strictly.
// ─────────────────────────────────────────────────────────────────────

/**
 * Drops each value identical (===) to an earlier one, keeping the first:
 * 1, "1" and 1.0 are three values, -0.0 and 0.0 one, NAN never repeats.
 * A list stays a list; a map keeps the keys of the values it keeps.
 * Repeats are found through a hash (Identity), so long lists stay linear.
 * Arrays are compared one by one in a list of up to 100 values, where that
 * is faster, and where their first 10,000 values are the same.
 * denormalize() returns the value unchanged: the repeats are not recorded.
 * Other values are returned unchanged.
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
    /** Up to so many values, comparing the arrays one by one takes less time than hashing them. */
    private const int SHORT_LIST = 100;

    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $isShort = count($value) <= self::SHORT_LIST;
        $seen = [];
        $arrays = [];
        $unique = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $identity = $isShort ? '' : Identity::ofArray($item);

                if (in_array(needle: $item, haystack: $arrays[$identity] ?? [], strict: true)) {
                    continue;
                }

                $arrays[$identity][] = $item;
            } elseif (($identity = Identity::of($item)) !== null) {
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
}
