<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Object;

use Closure;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use Stringable;

// ── Rule: UuidRule ───────────────────────────────────────────────────
// UUIDs to their canonical string, and back to UUID objects.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes a UUID, given as a string or as an object whose string form is
 * one, in its canonical form: 36 lowercase characters, hyphens at 8, 13,
 * 18 and 23. Uppercase digits, braces ("{…}"), the "urn:uuid:" prefix
 * and the 32-digit form without hyphens are accepted; any 128-bit value
 * in that layout is, the version and variant not being checked.
 * denormalize() writes the canonical string too, or builds 'class' from
 * it through its static fromString(). Values that are not UUIDs are
 * returned unchanged.
 *
 * Preconditions: 'class', when set, has a public static fromString()
 * that takes the canonical string.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none; denormalize() calls 'class'::fromString().
 *
 * Example:
 *
 *     ['id' => [['uuid', ['class' => Uuid::class]]]]
 *
 * References: ADR-002; SPEC-002 §1.
 *
 * @internal
 */
final readonly class UuidRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        $text = is_string($value) || $value instanceof Stringable ? (string) $value : '';

        return self::canonical($text) ?? $value;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        $factory = $context->hasParameter('class') ? self::factory($context) : null;
        $uuid = is_string($value) ? self::canonical($value) : null;

        if ($uuid === null) {
            return $value;
        }

        return $factory === null ? $uuid : $factory($uuid);
    }

    #[\Override]
    public function name(): string
    {
        return 'object.uuid';
    }

    private static function canonical(string $value): ?string
    {
        $inner = match (true) {
            stripos($value, 'urn:uuid:') === 0 => substr($value, 9),
            str_starts_with($value, '{') && str_ends_with($value, '}') => substr(string: $value, offset: 1, length: -1),
            default => $value,
        };

        if (preg_match(pattern: '/\A([0-9a-f]{8})(-?)([0-9a-f]{4})\2([0-9a-f]{4})\2([0-9a-f]{4})\2([0-9a-f]{12})\z/i', subject: $inner, matches: $parts) !== 1) {
            return null;
        }

        return strtolower(implode('-', [$parts[1], $parts[3], $parts[4], $parts[5], $parts[6]]));
    }

    private static function factory(NormalizationContext $context): Closure
    {
        $factory = [$context->stringParameter('class'), 'fromString'];

        return is_callable($factory) ? Closure::fromCallable($factory) : throw InvalidRuleException::invalidParameter(field: $context->field, parameter: 'class', expected: 'a class with a public static fromString()');
    }
}
