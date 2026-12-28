<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Result;

// ── Result: FieldChange ──────────────────────────────────────────────
// One change a rule made to one field.
// ─────────────────────────────────────────────────────────────────────

/**
 * Records that a rule changed the value of a field: the field as written
 * in the rule map, the rule's name, and the value before and after.
 * Rules that leave a value as it was record nothing.
 *
 * Preconditions: built by the engine when tracking is on, in either
 * direction.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; before and after hold input values, so do not log
 * them where the input itself may not go.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 *
 * $result = new NormalizerEngine()->normalize(['quantity' => 3], ['quantity' => ['int_to_string']]);
 * $change = $result->changesFor('quantity')[0];
 *
 * assert($change->ruleName === 'type.int_to_string');
 * assert($change->before === 3 && $change->after === '3');
 * ```
 *
 * References: ADR-002; SPEC-001 §6.
 *
 * @api
 */
final readonly class FieldChange
{
    public function __construct(
        public string $field,
        public string $ruleName,
        public mixed $before,
        public mixed $after,
    ) {}
}
