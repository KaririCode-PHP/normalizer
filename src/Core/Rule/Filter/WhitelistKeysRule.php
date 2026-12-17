<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Filter;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\Keys;

// ── Rule: WhitelistKeysRule ──────────────────────────────────────────
// Only the keys a list names, both ways.
// ─────────────────────────────────────────────────────────────────────

/**
 * Keeps the entries of an array whose keys 'keys' names and drops the
 * rest, in both directions, so a map written out or read in never
 * carries more than the names it should. Order and keys are kept. Other
 * values are returned unchanged.
 *
 * Preconditions: 'keys' is a list of strings and integers.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['address' => [['whitelist_keys', ['keys' => ['street', 'city', 'zip']]]]]
 *
 * References: ADR-002; SPEC-002 §5.
 *
 * @internal
 */
final readonly class WhitelistKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $keys = Keys::named($context);

        return is_array($value) ? array_intersect_key($value, $keys) : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $this->normalize($value, $context);
    }

    #[\Override]
    public function name(): string
    {
        return 'filter.whitelist_keys';
    }
}
