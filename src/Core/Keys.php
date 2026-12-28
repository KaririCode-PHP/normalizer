<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core;

use Closure;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Exception\InvalidRuleException;

// ── Core: Keys ───────────────────────────────────────────────────────
// Renames the keys of arrays without losing an entry.
// ─────────────────────────────────────────────────────────────────────

/**
 * Renames the keys of an array through a function, refusing a renaming
 * that would give two entries one key, and reads the 'keys' parameter of
 * the filter rules. snake() and camel() are the two key cases the format
 * rules convert between; a key without letters or digits keeps its name.
 *
 * Preconditions: rename() returns the same key for the same input.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\Keys;
 *
 * $renamed = Keys::renamed(['customerName' => 'Ana'], Keys::snake(...), recursive: false);
 *
 * assert($renamed === ['customer_name' => 'Ana']);
 * assert(Keys::camel('order_total') === 'orderTotal');
 * ```
 *
 * References: ADR-005; SPEC-002 §4, §5.
 *
 * @api
 */
final class Keys
{
    /**
     * Returns the array with each key replaced by rename($key), nested
     * arrays included when $recursive, or null when two entries of one
     * array would end up under the same key.
     *
     * @param array<array-key, mixed>                $array
     * @param Closure(int|string): (int|string)     $rename
     *
     * @return array<array-key, mixed>|null
     */
    public static function renamed(array $array, Closure $rename, bool $recursive): ?array
    {
        $renamed = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($array as $key => $item) {
            if ($recursive && is_array($item)) {
                $item = self::renamed(array: $item, rename: $rename, recursive: true);

                if ($item === null) {
                    return null;
                }
            }

            $name = $rename($key);

            if (array_key_exists($name, $renamed)) {
                return null;
            }

            $renamed += [$name => $item];
        }

        return $renamed;
    }

    public static function snake(int|string $key): int|string
    {
        $words = is_string($key) ? Words::of($key) : [];

        return $words === [] ? $key : implode('_', array_map(static fn(string $word): string => mb_strtolower($word, 'UTF-8'), $words));
    }

    public static function camel(int|string $key): int|string
    {
        $words = is_string($key) ? Words::of($key) : [];

        if ($words === []) {
            return $key;
        }

        $first = mb_strtolower(array_shift($words), 'UTF-8');

        return $first . implode('', array_map(Words::capitalize(...), $words));
    }

    /**
     * Reads 'keys', the list of keys a filter rule names, as a map of
     * those keys for array_intersect_key() and array_diff_key().
     *
     * @return array<array-key, true>
     */
    public static function named(NormalizationContext $context): array
    {
        $keys = $context->arrayParameter('keys');
        $named = [];

        foreach ($keys as $key) {
            if (!is_int($key) && !is_string($key)) {
                throw InvalidRuleException::keysListHoldsAnInvalidKey(field: $context->field, givenType: get_debug_type($key));
            }

            $named[$key] = true;
        }

        return array_is_list($keys)
            ? $named
            : throw InvalidRuleException::keysNotAList($context->field);
    }
}
