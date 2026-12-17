<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Type;

use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Exception\InvalidRuleException;

// ── Rule: BoolToStringRule ───────────────────────────────────────────
// Booleans to two words, and those words back to booleans.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes true as 'true_value' ("true" unless set) and false as
 * 'false_value' ("false" unless set), and reads either word back,
 * ignoring case ("TRUE", "Sim"). Other values, and strings that are
 * neither word, are returned unchanged.
 *
 * Preconditions: the two words differ when case is ignored, so each
 * reads back as itself.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['active' => [['bool_to_string', ['true_value' => 'sim', 'false_value' => 'não']]]]
 *
 * References: ADR-002; SPEC-002 §2.
 *
 * @internal
 */
final readonly class BoolToStringRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        [$true, $false] = self::words($context);

        if (!is_bool($value)) {
            return $value;
        }

        return $value ? $true : $false;
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        [$true, $false] = self::words($context);

        return match (is_string($value) ? mb_strtolower($value, 'UTF-8') : null) {
            mb_strtolower($true, 'UTF-8') => true,
            mb_strtolower($false, 'UTF-8') => false,
            default => $value,
        };
    }

    #[\Override]
    public function name(): string
    {
        return 'type.bool_to_string';
    }

    /**
     * @return array{string, string}
     */
    private static function words(NormalizationContext $context): array
    {
        $true = $context->stringParameter('true_value', 'true');
        $false = $context->stringParameter('false_value', 'false');

        if (mb_strtolower($true, 'UTF-8') === mb_strtolower($false, 'UTF-8')) {
            throw InvalidRuleException::invalidParameter(field: $context->field, parameter: 'false_value', expected: 'a word other than true_value, ignoring case');
        }

        return [$true, $false];
    }
}
