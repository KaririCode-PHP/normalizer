<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Filter;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\Keys;

// ── Rule: BlacklistKeysRule ──────────────────────────────────────────
// Without the keys a list names, both ways.
// ─────────────────────────────────────────────────────────────────────

/**
 * Drops the entries of an array whose keys 'keys' names, in both
 * directions. A blacklist lets new keys through as they appear; prefer
 * whitelist_keys where the names are known. Order and keys are kept.
 * Other values are returned unchanged.
 *
 * Preconditions: 'keys' is a list of strings and integers.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['user' => [['blacklist_keys', ['keys' => ['password_hash']]]]]
 *
 * References: ADR-002; SPEC-002 §5.
 *
 * @internal
 */
final readonly class BlacklistKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $keys = Keys::named($context);

        return is_array($value) ? array_diff_key($value, $keys) : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        return $this->normalize($value, $context);
    }

    #[\Override]
    public function name(): string
    {
        return 'filter.blacklist_keys';
    }
}
