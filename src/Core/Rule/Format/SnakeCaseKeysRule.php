<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Format;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\Keys;

// ── Rule: SnakeCaseKeysRule ──────────────────────────────────────────
// Map keys to snake_case, and back to camelCase.
// ─────────────────────────────────────────────────────────────────────

/**
 * Renames the string keys of an array to snake_case ("userName" and
 * "user-name" become "user_name") and, on denormalize(), to camelCase,
 * so DTO property names and wire names convert both ways. Words break at
 * case changes and at anything that is not a letter or a digit; integer
 * keys and keys without letters or digits keep their names. With
 * 'recursive', nested arrays are renamed too. When two keys of one array
 * would get the same name, the value is returned unchanged instead of
 * losing an entry. Other values are returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['profile' => [['snake_case_keys', ['recursive' => true]]]]
 *
 * References: ADR-005; SPEC-002 §4.
 *
 * @internal
 */
final readonly class SnakeCaseKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $recursive = $context->boolParameter('recursive', false);

        return is_array($value) ? Keys::renamed(array: $value, rename: Keys::snake(...), recursive: $recursive) ?? $value : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        $recursive = $context->boolParameter('recursive', false);

        return is_array($value) ? Keys::renamed(array: $value, rename: Keys::camel(...), recursive: $recursive) ?? $value : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'format.snake_case_keys';
    }
}
