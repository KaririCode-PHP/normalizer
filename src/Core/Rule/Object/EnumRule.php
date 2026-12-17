<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Rule\Object;

use BackedEnum;
use KaririCode\Normalizer\Contract\NormalizationContext;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Exception\InvalidRuleException;
use UnitEnum;

// ── Rule: EnumRule ───────────────────────────────────────────────────
// Enum cases to their values or names, and back to cases.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes a backed enum case as its value and a pure enum case as its
 * name, and reads them back into cases of 'enum_class': a backed enum
 * takes values of its backing type only (the int 2, not the string "2"),
 * a pure enum takes case names. A value no case has, and any other
 * value, is returned unchanged.
 *
 * Preconditions: denormalize() needs 'enum_class', the name of an enum.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['plan' => [['enum', ['enum_class' => Plan::class]]]]
 *
 * References: ADR-002; SPEC-002 §1.
 *
 * @internal
 */
final readonly class EnumRule implements NormalizationRule
{
    #[\Override]
    public function normalize(mixed $value, NormalizationContext $context): mixed
    {
        return match (true) {
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum => $value->name,
            default => $value,
        };
    }

    #[\Override]
    public function denormalize(mixed $value, NormalizationContext $context): mixed
    {
        foreach (self::enum($context)::cases() as $case) {
            if (($case instanceof BackedEnum ? $case->value : $case->name) === $value) {
                return $case;
            }
        }

        return $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'object.enum';
    }

    /**
     * @return class-string<UnitEnum>
     */
    private static function enum(NormalizationContext $context): string
    {
        $class = $context->stringParameter('enum_class');

        return is_a(object_or_class: $class, class: UnitEnum::class, allow_string: true) ? $class : throw InvalidRuleException::invalidParameter(field: $context->field, parameter: 'enum_class', expected: 'the name of an enum');
    }
}
