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
 *     $change->field;    // 'createdAt'
 *     $change->ruleName; // 'object.datetime'
 *     $change->after;    // '2026-11-28T10:30:00.000000+00:00'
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
