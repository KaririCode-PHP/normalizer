<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Collection;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;

// ── Rule: CompactRule ────────────────────────────────────────────────
// Arrays without null and empty-string entries.
// ─────────────────────────────────────────────────────────────────────

/**
 * Drops the entries of an array that are null or the empty string;
 * false, 0, "0" and empty arrays stay. A list stays a list; a map keeps
 * the keys of the entries it keeps. Nested arrays are not walked.
 * denormalize() returns the value unchanged: the dropped entries are not
 * recorded. Other values are returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['phones' => ['compact']]
 *
 * References: ADR-002; SPEC-002 §3.
 *
 * @internal
 */
final readonly class CompactRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        $kept = array_filter($value, static fn(mixed $item): bool => $item !== null && $item !== '');

        return array_is_list($value) ? array_values($kept) : $kept;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'collection.compact';
    }
}
