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
 * 1, "1" and 1.0 are three values, -0.0 and 0.0 one; a NAN never repeats.
 * A list stays a list; a map keeps the keys of the values it keeps.
 * The values of a list of up to 100 are compared one by one. In a longer one
 * a hash finds the repeats (Identity), and an array is compared only with
 * those of the same hash, so the time grows with the list and not with its
 * square, also when a client chose the values. SECURITY.md names the two
 * exceptions.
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
 * References: ADR-002; SPEC-002 §3; CWE-407.
 *
 * @see https://cwe.mitre.org/data/definitions/407.html
 *
 * @internal
 */
final readonly class UniqueValuesRule implements NormalizationRule
{
    /** The values of a list this short are compared one by one: 4,950 comparisons at most. */
    private const int SHORT_LIST = 100;

    /** The values of an array that its hash covers: enough to tell most rows apart, however long they are. */
    private const int FIRST_VALUES = 20;

    /** What the hash covers instead where many arrays have the same first values. */
    private const int MOST_VALUES = 100_000;

    /** So many arrays with one hash are compared one by one before the longer hash is worth its time. */
    private const int ALIKE = 10;

    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $unique = count($value) <= self::SHORT_LIST ? self::uniqueOfFew($value) : self::uniqueOfMany($value);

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
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    private static function uniqueOfFew(array $values): array
    {
        $unique = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($values as $key => $item) {
            if (!in_array(needle: $item, haystack: $unique, strict: true)) {
                $unique += [$key => $item];
            }
        }

        return $unique;
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    private static function uniqueOfMany(array $values): array
    {
        $secret = random_bytes(16);
        $seen = [];
        $arrays = [];
        $unique = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($values as $key => $item) {
            if (is_array($item)) {
                $hash = self::hashAmong(item: $item, arrays: $arrays, secret: $secret);

                if (in_array(needle: $item, haystack: $arrays[$hash] ?? [], strict: true)) {
                    continue;
                }

                $arrays[$hash][] = $item;
            } elseif (($hash = Identity::of($item, $secret)) !== null) {
                if (isset($seen[$hash])) {
                    continue;
                }

                $seen[$hash] = true;
            }

            $unique += [$key => $item];
        }

        return $unique;
    }

    /**
     * The hash under which $item is among the arrays, or has to be added to them.
     *
     * @param array<array-key, mixed>                      $item
     * @param array<string, list<array<array-key, mixed>>> $arrays the different arrays so far, by their hash
     */
    private static function hashAmong(array $item, array $arrays, #[\SensitiveParameter] string $secret): string
    {
        $hash = Identity::ofArray(items: $item, secret: $secret, values: self::FIRST_VALUES);
        $alike = $arrays[$hash] ?? [];

        return count($alike) < self::ALIKE || in_array(needle: $item, haystack: $alike, strict: true)
            ? $hash
            : Identity::ofArray(items: $item, secret: $secret, values: self::MOST_VALUES);
    }
}
