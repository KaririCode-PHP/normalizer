<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Event;

// ── Event: NormalizationStartedEvent ─────────────────────────────────
// Announces a call before its first rule runs.
// ─────────────────────────────────────────────────────────────────────

/**
 * Tells the observer which fields are about to be normalized or
 * denormalized, in which direction, and when (Unix time in seconds, with
 * microseconds). It carries field names only, never values.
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
 * use KaririCode\Normalizer\Event\NormalizationStartedEvent;
 *
 * $announced = [];
 * $engine = new NormalizerEngine(observer: static function (object $event) use (&$announced): void {
 *     if ($event instanceof NormalizationStartedEvent) {
 *         $announced = $event->fields;
 *     }
 * });
 *
 * $engine->normalize(['quantity' => 3], ['quantity' => ['int_to_string']]);
 *
 * assert($announced === ['quantity']);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class NormalizationStartedEvent
{
    /**
     * @param list<string> $fields
     */
    public function __construct(
        public array $fields,
        public Operation $operation,
        public float $timestamp,
    ) {}
}
