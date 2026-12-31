<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use HashContext;

// ── Core: Identity ───────────────────────────────────────────────────
// A hash that identical values share, to find the repeats of a list.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives a value a hash that every value identical (===) to it has too, so
 * that the repeats of a long list are found without comparing each value
 * with all the others. of() tells scalars and objects apart: 1, "1", 1.0 and
 * true differ, -0.0 and 0.0 do not, and two objects never share a hash.
 * ofArray() covers the keys and the first values of an array in their order,
 * at every level. Arrays that differ only after those, or in a NAN, share
 * it, so the caller still compares them.
 *
 * The hash depends on a secret of the caller. Without it, a client could
 * choose values whose texts collide in PHP's own hash tables, and a list of
 * them would take quadratic time.
 *
 * Preconditions: the secret is random, and new for each list. The objects
 * live as long as their hashes are used, because PHP gives the id of a freed
 * object to a new one.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none; no code of an object runs.
 *
 * Example: `Identity::of(1, $secret)` differs from `Identity::of('1', $secret)`.
 *
 * References: SPEC-002 §3; CWE-407.
 *
 * @see https://cwe.mitre.org/data/definitions/407.html
 *
 * @internal used by UniqueValuesRule
 */
final class Identity
{
    /** The hash of a scalar, null, an object or a resource, also a closed one; null for an array and for NAN. */
    public static function of(mixed $value, #[\SensitiveParameter] string $secret): ?string
    {
        $text = self::text($value);

        // Nobody sees the hash, so the secret in front of the text is enough.
        return $text === null ? null : hash(algo: 'sha256', data: $secret . $text, binary: true);
    }

    /**
     * An array that holds itself through a reference has no end, so the hash
     * covers a number of values.
     *
     * @param array<array-key, mixed> $items
     * @param positive-int            $values of all levels together
     */
    public static function ofArray(array $items, #[\SensitiveParameter] string $secret, int $values): string
    {
        $hash = hash_init('sha256');
        hash_update($hash, $secret);
        self::add(hash: $hash, items: $items, left: $values);

        return hash_final($hash, binary: true);
    }

    /**
     * @param array<array-key, mixed> $items
     * @param int                     $left  the values that the hash may still cover
     */
    private static function add(HashContext $hash, array $items, int &$left): void
    {
        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($items as $key => $item) {
            if ($left-- <= 0) {
                return;
            }

            hash_update($hash, serialize($key));

            if (is_array($item)) {
                hash_update($hash, '[');
                self::add(hash: $hash, items: $item, left: $left);
                hash_update($hash, ']');
            } else {
                hash_update($hash, self::text($item) ?? '?');
            }
        }
    }

    /**
     * Each text says where it ends, so nothing in a string can look like the
     * next key or value: serialize() writes its length first. A float is its
     * bits, because its digits depend on serialize_precision, and adding 0.0
     * turns -0.0 into 0.0.
     */
    private static function text(mixed $value): ?string
    {
        return match (true) {
            is_float($value) => is_nan($value) ? null : 'f' . pack('E', $value + 0.0),
            is_object($value) => 'o' . serialize(spl_object_id($value)),
            is_resource($value), gettype($value) === 'resource (closed)' => 'r' . serialize((int) $value),
            is_scalar($value), $value === null => serialize($value),
            default => null,
        };
    }
}
