<?php

declare(strict_types=1);

namespace KaririCode\Normalizer\Configuration;

// ── Configuration: NormalizerConfiguration ───────────────────────────
// Whether the engine records the changes the rules make.
// ─────────────────────────────────────────────────────────────────────

/**
 * Turns the record of changes on (the default) or off. Without it, the
 * result still holds the input and the converted copy; only the list of
 * FieldChange entries stays empty, which saves memory on large inputs.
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
 * use KaririCode\Normalizer\Configuration\NormalizerConfiguration;
 * use KaririCode\Normalizer\Core\NormalizerEngine;
 *
 * $engine = new NormalizerEngine(configuration: new NormalizerConfiguration(trackChanges: false));
 *
 * $result = $engine->normalize(['quantity' => 3], ['quantity' => ['int_to_string']]);
 *
 * assert($result->get('quantity') === '3');
 * assert($result->changeCount() === 0);
 * ```
 *
 * References: ADR-002; SPEC-001 §8.
 *
 * @api
 */
final readonly class NormalizerConfiguration
{
    public function __construct(
        public bool $trackChanges = true,
    ) {}
}
