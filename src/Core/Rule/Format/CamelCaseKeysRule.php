<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Format;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\Keys;

// ── Rule: CamelCaseKeysRule ──────────────────────────────────────────
// Map keys to camelCase, and back to snake_case.
// ─────────────────────────────────────────────────────────────────────

/**
 * Renames the string keys of an array to camelCase ("user_name" and
 * "user-name" become "userName") and, on denormalize(), to snake_case:
 * the mirror of snake_case_keys, for wire formats that use camelCase.
 * Words break at case changes and at anything that is not a letter or a
 * digit; integer keys and keys without letters or digits keep their
 * names. With 'recursive', nested arrays are renamed too. When two keys
 * of one array would get the same name, the value is returned unchanged
 * instead of losing an entry. Other values are returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['settings' => ['camel_case_keys']]
 *
 * References: ADR-005; SPEC-002 §4.
 *
 * @internal
 */
final readonly class CamelCaseKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $recursive = $context->boolParameter('recursive', false);

        return is_array($value) ? Keys::renamed(array: $value, rename: Keys::camel(...), recursive: $recursive) ?? $value : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        $recursive = $context->boolParameter('recursive', false);

        return is_array($value) ? Keys::renamed(array: $value, rename: Keys::snake(...), recursive: $recursive) ?? $value : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'format.camel_case_keys';
    }
}
