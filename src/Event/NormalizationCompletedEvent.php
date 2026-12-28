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
 * ```php
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 * use KaririCode\Normalizer\Event\NormalizationCompletedEvent;
 *
 * $changes = 0;
 * $engine = new NormalizerEngine(observer: static function (object $event) use (&$changes): void {
 *     if ($event instanceof NormalizationCompletedEvent) {
 *         $changes = count($event->result->changes);   // count, do not log the values
 *     }
 * });
 *
 * $engine->normalize(['quantity' => 3], ['quantity' => ['int_to_string']]);
 *
 * assert($changes === 1);
 * ```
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
