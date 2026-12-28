<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Event;

// ── Event: Operation ─────────────────────────────────────────────────
// Which direction an event's call went: into plain form or back.
// ─────────────────────────────────────────────────────────────────────

/**
 * Tells an observer whether the call behind an event normalized
 * (Normalize) or denormalized (Denormalize), so one listener can measure
 * both directions apart.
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
 * use KaririCode\Normalizer\Event\Operation;
 *
 * $seen = [];
 * $engine = new NormalizerEngine(observer: static function (object $event) use (&$seen): void {
 *     if ($event instanceof NormalizationCompletedEvent) {
 *         $seen[] = $event->operation;
 *     }
 * });
 *
 * $engine->normalize([], []);
 * $engine->denormalize([], []);
 *
 * assert($seen === [Operation::Normalize, Operation::Denormalize]);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5 and E-003 (pure: nothing reads a backing value).
 *
 * @api
 */
enum Operation
{
    case Normalize;
    case Denormalize;
}
