<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Core\Result;

use KaririCode\Normalizer\Core\DataPath;

// ── Result: NormalizationResult ──────────────────────────────────────
// The input, its normalized copy and every change between them.
// ─────────────────────────────────────────────────────────────────────

/**
 * Holds the input as it came, the converted copy with the same shape
 * (normalized or denormalized), and the changes the rules made in order.
 * Fields are read by dotted path. changedFields(), changesFor() and
 * changeCount() read the record of changes, which is empty when tracking
 * is off; wasChanged() and isFieldChanged() compare the data itself.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 *
 * $result = new NormalizerEngine()->normalize(
 *     ['meta' => ['coupon' => 'OFF10', 'note' => null, 'channel' => 'web']],
 *     ['meta' => ['compact', 'sort_keys']],
 * );
 *
 * assert($result->get('meta') === ['channel' => 'web', 'coupon' => 'OFF10']);
 * assert($result->wasChanged());
 * assert($result->changeCount() === 2);
 * ```
 *
 * References: ADR-002; SPEC-001 §6.
 *
 * @api
 */
final readonly class NormalizationResult
{
    /**
     * @param array<array-key, mixed> $original
     * @param array<array-key, mixed> $converted
     * @param list<FieldChange> $changes
     */
    public function __construct(
        public array $original,
        public array $converted,
        public array $changes = [],
    ) {}

    public function get(string $field): mixed
    {
        return DataPath::value($this->converted, $field);
    }

    public function wasChanged(): bool
    {
        return $this->original !== $this->converted;
    }

    public function isFieldChanged(string $field): bool
    {
        return DataPath::value($this->original, $field) !== DataPath::value($this->converted, $field);
    }

    /**
     * @return list<string> the fields changes were recorded for, in the order they changed
     */
    public function changedFields(): array
    {
        return array_values(array_unique(array_map(static fn(FieldChange $change): string => $change->field, $this->changes)));
    }

    /**
     * @return list<FieldChange>
     */
    public function changesFor(string $field): array
    {
        return array_values(array_filter($this->changes, static fn(FieldChange $change): bool => $change->field === $field));
    }

    public function changeCount(): int
    {
        return count($this->changes);
    }
}
