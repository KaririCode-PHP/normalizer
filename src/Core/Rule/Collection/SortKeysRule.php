<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Collection;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

// ── Rule: SortKeysRule ───────────────────────────────────────────────
// Maps in the byte order of their keys, for a canonical form.
// ─────────────────────────────────────────────────────────────────────

/**
 * Sorts the entries of a map by key, compared as strings byte by byte,
 * so equal maps get one form whatever order they were built in. Lists
 * keep their order: their keys are positions. With 'recursive', arrays
 * nested at any depth are sorted the same way. denormalize() returns the
 * value unchanged: the order before is not recorded. Other values are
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
 *     ['payload' => [['sort_keys', ['recursive' => true]]]]
 *
 * References: ADR-002; SPEC-002 §3.
 *
 * @internal
 */
final readonly class SortKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $recursive = $context->boolParameter('recursive', false);

        return is_array($value) ? self::sorted(array: $value, recursive: $recursive) : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'collection.sort_keys';
    }

    /**
     * @param array<array-key, mixed> $array
     *
     * @return array<array-key, mixed>
     */
    private static function sorted(array $array, bool $recursive): array
    {
        if (!array_is_list($array)) {
            ksort($array, SORT_STRING);
        }

        $nested = [];

        /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($recursive ? $array : [] as $key => $item) {
            if (is_array($item)) {
                $nested[$key] = self::sorted(array: $item, recursive: true);
            }
        }

        // array_replace() gives a new array: a write into this one would go through the PHP references of the caller.
        return $nested === [] ? $array : array_replace($array, $nested);
    }
}
