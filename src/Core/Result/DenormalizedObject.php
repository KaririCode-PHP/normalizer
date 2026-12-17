<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Result;

// ── Result: DenormalizedObject ───────────────────────────────────────
// A copy of a target object filled from plain data, with its result.
// ─────────────────────────────────────────────────────────────────────

/**
 * Returns what AttributeNormalizer::denormalize() produced: a copy of
 * the target whose #[Normalize] properties hold the denormalized values
 * the data had for them (the target itself when the data set nothing),
 * and the NormalizationResult of the denormalization.
 *
 * Preconditions: built by AttributeNormalizer.
 *
 * Thread-safety: immutable; the object is whatever the change applier
 * returned.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $denormalized = $normalizer->denormalize(data: $payload, target: new Report());
 *     $report = $denormalized->object;           // a new Report with a DateTimeImmutable and an enum case
 *     $denormalized->result->changedFields();    // ['createdAt', 'status']
 *
 * References: ADR-003.
 *
 * @api
 */
final readonly class DenormalizedObject
{
    public function __construct(
        public object $object,
        public NormalizationResult $result,
    ) {}
}
