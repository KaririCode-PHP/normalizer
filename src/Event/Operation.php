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
 *     if ($event->operation === Operation::Denormalize) { $metrics->increment('denormalizations'); }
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
