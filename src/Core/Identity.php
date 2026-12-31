<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use HashContext;

// ── Core: Identity ───────────────────────────────────────────────────
// A text that identical values share, to find repeats through a hash.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives a value a text that every value identical (===) to it has too, so
 * that the repeats of a long list are found without comparing each value
 * with all the others. of() tells scalars and objects apart exactly: 1,
 * "1", 1.0 and true differ, -0.0 and 0.0 do not, and two objects never
 * share a text. ofArray() covers the keys and the values of an array in
 * their order, at every level, up to 10,000 values. Arrays that differ only
 * after those, or in a NAN or a resource, share it, so the caller still
 * compares them. It is a cryptographic hash, so nobody can make up input
 * whose arrays all have the same text.
 *
 * Preconditions: the objects live as long as their texts are used, because
 * PHP gives the id of a freed object to a new one.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none; no code of an object runs.
 *
 * Example: `Identity::of(1)` is `1`, and `Identity::of('1')` is `'1'`, with
 * the quotes.
 *
 * References: SPEC-002 §3; CWE-407.
 *
 * @see https://cwe.mitre.org/data/definitions/407.html
 *
 * @internal used by UniqueValuesRule
 */
final class Identity
{
    /** An array that holds itself through a reference has no end. */
    private const int MAX_VALUES = 10_000;

    /** The text of a scalar, of null or of an object; null for arrays, resources and NAN. */
    public static function of(mixed $value): ?string
    {
        return match (true) {
            is_float($value) && is_nan($value) => null,
            $value === 0.0 => '0.0',
            is_object($value) => 'object:' . spl_object_id($value),
            is_scalar($value), $value === null => var_export($value, true),
            default => null,
        };
    }

    /**
     * @param array<array-key, mixed> $items
     */
    public static function ofArray(array $items): string
    {
        $hash = hash_init('sha256');
        $left = self::MAX_VALUES;
        self::add(hash: $hash, items: $items, left: $left);

        return hash_final($hash);
    }

    /**
     * @param array<array-key, mixed> $items
     * @param int                     $left  the values that the text may still cover
     */
    private static function add(HashContext $hash, array $items, int &$left): void
    {
        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($items as $key => $item) {
            if ($left-- <= 0) {
                return;
            }

            if (is_array($item)) {
                hash_update($hash, var_export($key, true) . '[');
                self::add(hash: $hash, items: $item, left: $left);
                hash_update($hash, ']');
            } else {
                hash_update($hash, var_export($key, true) . '=' . (self::of($item) ?? '?') . ';');
            }
        }
    }
}
