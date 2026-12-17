<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Event;

use KaririCode\Normalizer\Core\Result\NormalizationResult;

// ── Event: NormalizationCompletedEvent ───────────────────────────────
// Reports a finished call, its direction and how long it took.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives the observer the result of a normalization or denormalization,
 * its direction and its duration in milliseconds, measured with the
 * monotonic clock. The result holds the input and its converted copy:
 * log names and counts, not the result itself, where the input may not
 * go.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     $observer = static function (object $event) use ($metrics): void {
 *         if ($event instanceof NormalizationCompletedEvent) {
 *             $metrics->observe('normalization_ms', $event->durationMs);
 *         }
 *     };
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class NormalizationCompletedEvent
{
    public function __construct(
        public NormalizationResult $result,
        public Operation $operation,
        public float $durationMs,
    ) {}
}
