<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Format;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Core\Keys;
use KaririCode\Normalizer\Exception\InvalidRuleException;

// ── Rule: PrefixKeysRule ─────────────────────────────────────────────
// A prefix on every key, and off again.
// ─────────────────────────────────────────────────────────────────────

/**
 * Puts 'prefix' before every key of an array ("name" becomes
 * "user_name" with the prefix "user_") and, on denormalize(), takes it
 * off the keys that start with it, leaving the others as they are. Keys
 * are compared as strings, so integer keys take part. When two keys
 * would get the same name, the value is returned unchanged instead of
 * losing an entry. Other values are returned unchanged.
 *
 * Preconditions: 'prefix' is a non-empty string.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['billing' => [['prefix_keys', ['prefix' => 'billing_']]]]
 *
 * References: ADR-005; SPEC-002 §4.
 *
 * @internal
 */
final readonly class PrefixKeysRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $prefix = self::prefix($context);

        return is_array($value)
            ? Keys::renamed(array: $value, rename: static fn(int|string $key): string => $prefix . $key, recursive: false) ?? $value
            : $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        $prefix = self::prefix($context);
        $strip = static fn(int|string $key): int|string => str_starts_with((string) $key, $prefix) ? substr((string) $key, strlen($prefix)) : $key;

        return is_array($value) ? Keys::renamed(array: $value, rename: $strip, recursive: false) ?? $value : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'format.prefix_keys';
    }

    private static function prefix(NormalizationContext $context): string
    {
        $prefix = $context->stringParameter('prefix');

        return $prefix !== '' ? $prefix : throw InvalidRuleException::invalidParameter(field: $context->field, parameter: 'prefix', expected: 'a non-empty string');
    }
}
