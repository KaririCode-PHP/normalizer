<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Attribute;

use Attribute;
use KaririCode\Normalizer\Contract\NormalizationRule;
use KaririCode\Normalizer\Exception\InvalidRuleException;

// ── Attribute: Normalize ─────────────────────────────────────────────
// Declares the normalization rules of a property.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lists, on a property, the rule definitions AttributeNormalizer applies
 * to its value in order, in the same forms the engine accepts: an alias,
 * a rule instance, or [alias or rule, parameters]. Repeatable; the rules
 * of every #[Normalize] on a property run in order.
 *
 * Preconditions: rules are positional; named arguments would be lost
 * between the attribute and the engine, so they throw
 * InvalidRuleException.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     #[Normalize('cpf_to_digits')]
 *     public string $cpf;
 *
 *     #[Normalize(['mask', ['keep_start' => 0, 'keep_end' => 4]])]
 *     public string $card;
 *
 * References: ADR-003; SPEC-001 §7.
 *
 * @api
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
final readonly class Normalize
{
    /** @var list<string|NormalizationRule|array<array-key, mixed>> */
    public array $rules;

    /**
     * @param string|NormalizationRule|array<array-key, mixed> ...$rules
     */
    public function __construct(string|NormalizationRule|array ...$rules)
    {
        $named = [];
        $list = [];

        foreach ($rules as $key => $rule) {
            if (is_string($key)) {
                $named[] = $key;
            } else {
                $list[] = $rule;
            }
        }

        if ($named !== []) {
            throw InvalidRuleException::namedArguments(attribute: 'Normalize', names: $named);
        }

        $this->rules = $list;
    }
}
